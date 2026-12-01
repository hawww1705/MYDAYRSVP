<?php

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Organization;
use App\Models\User;
use App\Models\Wish;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

test('event dashboard numbers, percentages, pending list, and reminder template match demo seeder data', function () {
    $this->seed(DatabaseSeeder::class);

    $eoAdmin = User::where('email', 'admin@myday.test')->firstOrFail();
    $event = Event::withoutGlobalScopes()->where('slug', 'pernikahan-raka-nadia')->firstOrFail();

    $this->actingAs($eoAdmin);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('Dashboard Event')
        ->assertSee('Auto-refresh tiap')
        ->assertSee('15 detik')
        ->assertSee('Tamu Belum Menjawab')
        ->assertSee('Kirim Pengingat WA');

    $this->getJson(route('events.show', $event))
        ->assertOk()
        ->assertJsonPath('stats.total_guests', 20)
        ->assertJsonPath('stats.attending_guests', 8)
        ->assertJsonPath('stats.declined_guests', 2)
        ->assertJsonPath('stats.pending_guests', 10)
        ->assertJsonPath('stats.sent_guests', 16)
        ->assertJsonPath('stats.opened_guests', 14)
        ->assertJsonPath('stats.responded_guests', 10)
        ->assertJsonPath('stats.total_pax_confirmed', 15)
        ->assertJsonPath('stats.wishes_count', 7)
        ->assertJsonPath('stats.response_percentage', fn ($val) => (float) $val === 50.0)
        ->assertJsonPath('stats.sent_percentage', fn ($val) => (float) $val === 80.0)
        ->assertJsonPath('stats.opened_percentage', fn ($val) => (float) $val === 70.0)
        ->assertJsonCount(10, 'pending_guests');

    // Update template pengingat WA per event
    $this->patch(route('events.reminder-template.update', $event), [
        'reminder_template' => 'Pengingat {nama}: konfirmasi {acara} di {link}',
    ])->assertRedirect(route('events.show', $event));

    expect($event->fresh()->reminderTemplate())->toBe('Pengingat {nama}: konfirmasi {acara} di {link}');
});

test('event rsvp export generates 3 styled sheets with live excel formulas, freeze panes, filters, conditional formatting, and xss/formula safety', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create(['slug' => 'export-wedding']);

    Guest::factory()->for($event)->create([
        'name' => '=CMD("calc")',
        'phone' => '6281234500001',
        'category' => 'VIP',
        'access_code' => 'ALYA00000001',
        'pax_allocated' => 3,
        'pax_confirmed' => 2,
        'rsvp_status' => RsvpStatus::Attending,
        'link_sent_at' => now()->subDay(),
        'first_opened_at' => now()->subHours(5),
        'responded_at' => now()->setDate(2026, 11, 20)->setTime(14, 30, 0),
    ]);

    Guest::factory()->for($event)->create([
        'name' => 'Bima Menunggu',
        'phone' => '6281234500002',
        'category' => 'Keluarga',
        'access_code' => 'BIMA00000002',
        'pax_allocated' => 2,
        'pax_confirmed' => null,
        'rsvp_status' => RsvpStatus::Pending,
        'link_sent_at' => null,
        'first_opened_at' => null,
        'responded_at' => null,
    ]);

    Wish::factory()->for($event)->create([
        'sender_name' => '@attacker',
        'message' => '+1+2 Selamat menempuh hidup baru!',
        'is_visible' => true,
    ]);

    $response = $this->actingAs($user)
        ->get(route('events.exports.rsvp', $event));

    $response->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=hasil-rsvp-export-wedding.xlsx');

    $spreadsheet = IOFactory::load($response->getFile()->getPathname());

    expect($spreadsheet->getSheetNames())->toBe(['Ringkasan', 'Daftar Tamu', 'Ucapan']);

    // Sheet 1: Ringkasan memakai rumus hidup SUM/COUNTIF/COUNTA
    $summarySheet = $spreadsheet->getSheetByName('Ringkasan');
    expect($summarySheet->getCell('B8')->getValue())->toBe("=COUNTA('Daftar Tamu'!A2:A3)")
        ->and($summarySheet->getCell('B9')->getValue())->toBe("=COUNTIF('Daftar Tamu'!E2:E3,\"Hadir\")")
        ->and($summarySheet->getCell('B10')->getValue())->toBe("=COUNTIF('Daftar Tamu'!E2:E3,\"Tidak Hadir\")")
        ->and($summarySheet->getCell('B11')->getValue())->toBe("=COUNTIF('Daftar Tamu'!E2:E3,\"Menunggu\")")
        ->and($summarySheet->getCell('B13')->getValue())->toBe("=SUMIF('Daftar Tamu'!E2:E3,\"Hadir\",'Daftar Tamu'!F2:F3)");

    // Sheet 2: Daftar Tamu dengan header rapi, freeze pane, autofilter, conditional style, dan formula escaping
    $guestsSheet = $spreadsheet->getSheetByName('Daftar Tamu');
    $guestRows = $guestsSheet->toArray();

    expect($guestRows[0])->toBe([
        'Nama',
        'No. WA',
        'Kategori',
        'Pax Alokasi',
        'Status',
        'Pax Konfirmasi',
        'Waktu Respons',
        'Status Link',
    ])
        ->and($guestRows[1])->toBe([
            '\'=CMD("calc")',
            '6281234500001',
            'VIP',
            '3',
            'Hadir',
            '2',
            '2026-11-20 14:30:00',
            'Sudah Dibuka',
        ])
        ->and($guestRows[2][0])->toBe('Bima Menunggu')
        ->and($guestsSheet->getFreezePane())->toBe('A2')
        ->and($guestsSheet->getAutoFilter()->getRange())->toBe('A1:H3')
        ->and($guestsSheet->getStyle('E2:E3')->getConditionalStyles())->toHaveCount(3);

    // Sheet 3: Ucapan ter-escape dari formula injection
    $wishesSheet = $spreadsheet->getSheetByName('Ucapan');
    $wishRows = $wishesSheet->toArray();

    expect($wishRows[0])->toBe(['Nama Pengirim', 'Ucapan & Doa', 'Status Tampil', 'Waktu Kirim'])
        ->and($wishRows[1][0])->toBe('\'@attacker')
        ->and($wishRows[1][1])->toBe('\'+1+2 Selamat menempuh hidup baru!');
});

test('google sheets sync tests connection, appends new rsvp row, and isolates sync errors without failing rsvp', function () {
    $sslConfig = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
    $windowsCnf = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';
    if (file_exists($windowsCnf)) {
        $sslConfig['config'] = $windowsCnf;
    }

    $res = openssl_pkey_new($sslConfig);
    expect($res)->not->toBeFalse();
    openssl_pkey_export($res, $privateKey, null, $sslConfig);

    $serviceAccountJson = json_encode([
        'type' => 'service_account',
        'client_email' => 'rsvp-sync@demo-project.iam.gserviceaccount.com',
        'private_key' => $privateKey,
        'token_uri' => 'https://oauth2.googleapis.com/token',
    ]);

    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create([
        'slug' => 'sheets-sync-event',
        'is_published' => true,
        'rsvp_deadline' => now()->addDays(5),
    ]);
    $guest = Guest::factory()->for($event)->create([
        'name' => 'Siti Sheets',
        'phone' => '6281277770001',
        'access_code' => 'SITI12345678',
        'pax_allocated' => 2,
    ]);

    $this->actingAs($user)
        ->patch(route('events.sheets.update', $event), [
            'sheets_enabled' => '1',
            'sheets_spreadsheet_id' => 'sheet_abc_123',
            'google_sheets_credentials' => $serviceAccountJson,
        ])
        ->assertRedirect(route('events.show', $event));

    expect($org->fresh()->google_sheets_credentials)->toBe($serviceAccountJson)
        ->and($event->fresh()->sheets_enabled)->toBeTrue()
        ->and($event->fresh()->sheets_spreadsheet_id)->toBe('sheet_abc_123');

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-oauth-token'], 200),
        'https://sheets.googleapis.com/v4/spreadsheets/sheet_abc_123?*' => Http::response([
            'properties' => ['title' => 'RSVP Pernikahan Demo'],
        ], 200),
        'https://sheets.googleapis.com/v4/spreadsheets/sheet_abc_123/values/A1%3AI1' => Http::sequence()
            ->push(['values' => [['guest_id', 'nama']]], 200)
            ->push(['error' => ['message' => 'Internal Sheets Error']], 500),
        'https://sheets.googleapis.com/v4/spreadsheets/sheet_abc_123/values/A%3AA' => Http::response([
            'values' => [['guest_id']],
        ], 200),
        'https://sheets.googleapis.com/v4/spreadsheets/sheet_abc_123/values/A%3AI:append*' => Http::response([
            'updates' => ['updatedRows' => 1],
        ], 200),
    ]);

    // Tes koneksi
    $this->actingAs($user)
        ->post(route('events.sheets.test', $event))
        ->assertRedirect(route('events.show', $event))
        ->assertSessionHas('success', 'Koneksi berhasil ke spreadsheet "RSVP Pernikahan Demo".');

    // Submit RSVP di halaman publik -> memicu SyncGuestToGoogleSheetJob (sync queue pada test env)
    $this->post('/i/sheets-sync-event/rsvp', [
        'submission_token' => (string) Str::uuid(),
        'access_code' => 'SITI12345678',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 2,
    ])->assertRedirect();

    Http::assertSent(fn ($req) => str_contains($req->url(), 'values/A%3AI:append')
        && $req['values'][0][0] === (string) $guest->id
        && $req['values'][0][1] === 'Siti Sheets'
        && $req['values'][0][5] === 'Hadir'
    );

    expect($event->fresh()->last_sheet_synced_at)->not->toBeNull();

    // Submit berikutnya mendapat HTTP 500 dari Google Sheets -> RSVP tamu tetap tersimpan sukses & error dicatat
    $this->post('/i/sheets-sync-event/rsvp', [
        'submission_token' => (string) Str::uuid(),
        'access_code' => 'SITI12345678',
        'rsvp_status' => 'declined',
    ])->assertRedirect();

    expect($guest->fresh()->rsvp_status)->toBe(RsvpStatus::Declined)
        ->and($event->fresh()->content['last_sheet_error'] ?? '')->toContain('Internal Sheets Error');
});

test('eo a cannot access eo b event rsvp export, guest links export, or sheets actions', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    $userA = User::factory()->forOrganization($orgA)->create();
    $eventB = Event::factory()->for($orgB)->create();

    $this->actingAs($userA);

    $this->get(route('events.exports.rsvp', $eventB))->assertNotFound();
    $this->get(route('events.exports.guest-links', $eventB))->assertNotFound();
    $this->post(route('events.sheets.test', $eventB))->assertNotFound();
    $this->post(route('events.sheets.resync', $eventB))->assertNotFound();
});
