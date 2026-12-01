<?php

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\ImportBatch;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function createGuestExcelUpload(array $rows, string $filename = 'tamu.xlsx'): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray($rows, null, 'A1');

    $tempPath = tempnam(sys_get_temp_dir(), 'rsvp_test_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tempPath);

    return new UploadedFile(
        $tempPath,
        $filename,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );
}

test('admin can download excel import template', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create();

    $response = $this->actingAs($user)
        ->get(route('events.imports.template', $event));

    $response->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=template-import-tamu.xlsx');
});

test('excel import supports optional no_wa, normalizes phones, generates 12-char access codes, rejects invalid rows, and records import batch', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create();

    // Tamu yang sudah ada di event ini
    Guest::factory()->for($event)->create([
        'name' => 'Tamu Eksisting',
        'phone' => '6281111111111',
    ]);

    $file = createGuestExcelUpload([
        ['nama', 'no_wa', 'pax', 'kategori'],
        ['Budi Santoso', '081234567890', 2, 'VIP'],
        ['Siti Aminah', '+6281398765432', 1, 'Keluarga'],
        ['Tamu Tanpa WA', '', 2, 'Rekan'], // no_wa kosong -> valid!
        ['Duplikat Event', '081111111111', 1, 'Media'], // duplikat dengan Tamu Eksisting
        ['Duplikat File', '+6281234567890', 2, 'VIP'], // duplikat dengan Budi Santoso
        ['Nomor Salah', '0215551234', 1, ''], // landline tidak valid
        ['', '081777888999', 2, ''], // nama kosong
        ['Pax Nol', '081999888777', 0, ''], // pax invalid
    ], 'undangan-sample.xlsx');

    $previewResponse = $this->actingAs($user)
        ->post(route('events.imports.preview', $event), ['file' => $file]);

    $previewResponse->assertOk()
        ->assertSee('6281234567890')
        ->assertSee('6281398765432')
        ->assertSee('Tamu Tanpa WA')
        ->assertSee('Duplikat Event')
        ->assertSee('Nomor Salah');

    preg_match('/name="preview_token" value="([^"]+)"/', $previewResponse->getContent(), $matches);
    $token = $matches[1] ?? null;
    expect($token)->not->toBeNull();

    // Download laporan baris gagal langsung dari preview
    $this->actingAs($user)
        ->get(route('events.imports.preview-failed-report', [$event, $token]))
        ->assertOk();

    // Konfirmasi import
    $confirmResponse = $this->actingAs($user)
        ->post(route('events.imports.confirm', $event), [
            'preview_token' => $token,
        ]);

    $confirmResponse->assertRedirect(route('events.imports.index', $event));

    // 3 tamu valid berhasil masuk + 1 tamu eksisting = 4 tamu, semua punya access_code unik 12 karakter
    $allGuests = Guest::where('event_id', $event->id)->get();
    expect($allGuests)->toHaveCount(4)
        ->and($allGuests->pluck('access_code')->filter()->unique()->count())->toBe(4);

    $budi = Guest::where('event_id', $event->id)->where('phone', '6281234567890')->first();
    $tanpaWa = Guest::where('event_id', $event->id)->where('name', 'Tamu Tanpa WA')->first();

    expect($budi)->not->toBeNull()
        ->and($budi->name)->toBe('Budi Santoso')
        ->and($budi->pax_allocated)->toBe(2)
        ->and($budi->category)->toBe('VIP')
        ->and($budi->rsvp_status)->toBe(RsvpStatus::Pending)
        ->and($budi->access_code)->toHaveLength(12)
        ->and($tanpaWa)->not->toBeNull()
        ->and($tanpaWa->phone)->toBeNull()
        ->and($tanpaWa->access_code)->toHaveLength(12);

    $batch = ImportBatch::where('event_id', $event->id)->first();
    expect($batch)->not->toBeNull()
        ->and($batch->file_name)->toBe('undangan-sample.xlsx')
        ->and($batch->total_rows)->toBe(8)
        ->and($batch->success_rows)->toBe(3)
        ->and($batch->failed_rows)->toBe(5)
        ->and($batch->errors)->toHaveCount(5);

    // Download laporan baris gagal dari riwayat batch
    $this->actingAs($user)
        ->get(route('events.imports.failed-report', [$event, $batch]))
        ->assertOk()
        ->assertHeader('content-disposition', "attachment; filename=laporan-gagal-batch-{$batch->id}.xlsx");
});

test('same phone number is allowed in different events within same organization and generates unique access code', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event1 = Event::factory()->for($org)->create();
    $event2 = Event::factory()->for($org)->create();

    Guest::factory()->for($event1)->create(['phone' => '6281234567890']);

    $this->actingAs($user)
        ->post(route('events.guests.store', $event2), [
            'name' => 'Budi Event 2',
            'phone' => '081234567890',
            'pax_allocated' => 2,
        ])
        ->assertRedirect(route('events.guests.index', $event2));

    $created = Guest::where('event_id', $event2->id)->where('phone', '6281234567890')->first();
    expect($created)->not->toBeNull()
        ->and($created->access_code)->toHaveLength(12);
});
