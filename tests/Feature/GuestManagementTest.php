<?php

use App\Enums\PaxRule;
use App\Enums\RsvpLogSource;
use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Organization;
use App\Models\RsvpLog;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

test('guest list supports search by name or access code, rsvp status filter, and link status filter', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create();

    Guest::factory()->for($event)->create([
        'name' => 'Dewi VIP',
        'phone' => '6281200001111',
        'access_code' => 'DEWI12345678',
        'rsvp_status' => RsvpStatus::Attending,
        'link_sent_at' => now()->subHours(3),
        'first_opened_at' => now()->subHour(),
        'opened_at' => now()->subHour(),
        'open_count' => 2,
    ]);

    Guest::factory()->for($event)->create([
        'name' => 'Sari Terkirim',
        'phone' => '6281200003333',
        'access_code' => 'SARI12345678',
        'rsvp_status' => RsvpStatus::Pending,
        'link_sent_at' => now()->subHours(2),
        'first_opened_at' => null,
        'open_count' => 0,
    ]);

    Guest::factory()->for($event)->create([
        'name' => 'Rudi Belum Kirim',
        'phone' => null,
        'access_code' => 'RUDI65432100',
        'rsvp_status' => RsvpStatus::Pending,
        'link_sent_at' => null,
        'first_opened_at' => null,
        'open_count' => 0,
    ]);

    $this->actingAs($user);

    $this->get(route('events.guests.index', [
        'event' => $event,
        'search' => 'DEWI12345678',
        'rsvp_status' => 'attending',
        'link_status' => 'opened',
    ]))
        ->assertOk()
        ->assertSee('Dewi VIP')
        ->assertDontSee('Sari Terkirim')
        ->assertDontSee('Rudi Belum Kirim');

    $this->get(route('events.guests.index', [
        'event' => $event,
        'link_status' => 'sent',
    ]))
        ->assertOk()
        ->assertSee('Sari Terkirim')
        ->assertDontSee('Dewi VIP')
        ->assertDontSee('Rudi Belum Kirim');

    $this->get(route('events.guests.index', [
        'event' => $event,
        'link_status' => 'unsent',
    ]))
        ->assertOk()
        ->assertSee('Rudi Belum Kirim')
        ->assertDontSee('Sari Terkirim');
});

test('guest detail includes /i/ link, whatsapp share url, mark-sent, regenerate code, manual edit, and manual override logging', function () {
    Log::spy();

    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create([
        'slug' => 'resepsi-test',
        'couple_title' => 'Raka & Nadia',
        'pax_rule' => PaxRule::MaxAllocation,
    ]);
    $guest = Guest::factory()->for($event)->create([
        'name' => 'Budi Awal',
        'phone' => '6281234560001',
        'access_code' => 'BUDI99887766',
        'pax_allocated' => 2,
        'rsvp_status' => RsvpStatus::Pending,
    ]);

    Wish::factory()->for($guest)->create([
        'sender_name' => 'Budi Awal',
        'message' => 'Selamat menempuh hidup baru!',
    ]);

    $this->actingAs($user);

    // Detail JSON untuk drawer
    $this->getJson(route('events.guests.show', [$event, $guest]))
        ->assertOk()
        ->assertJsonPath('guest.name', 'Budi Awal')
        ->assertJsonPath('guest.access_code', 'BUDI99887766')
        ->assertJsonPath('guest.invitation_url', url('/i/resepsi-test?code=BUDI99887766'))
        ->assertJsonPath('wishes.0.message', 'Selamat menempuh hidup baru!');

    // Update template pesan WhatsApp
    $this->patch(route('events.whatsapp-template.update', $event), [
        'whatsapp_template' => 'Halo {nama}, yuk buka {link} untuk acara {acara} pada {tanggal}',
    ])->assertRedirect();

    expect($guest->fresh()->buildWhatsappMessage($event->fresh()))
        ->toContain('Halo Budi Awal')
        ->toContain(url('/i/resepsi-test?code=BUDI99887766'))
        ->toContain('Raka & Nadia');

    // Tandai terkirim
    $this->patchJson(route('events.guests.mark-sent', [$event, $guest]))
        ->assertOk()
        ->assertJsonPath('guest.link_status_key', 'sent');

    expect($guest->fresh()->link_sent_at)->not->toBeNull();

    // Regenerate kode akses
    $this->postJson(route('events.guests.regenerate-code', [$event, $guest]))
        ->assertOk();

    expect($guest->fresh()->access_code)->not->toBe('BUDI99887766')
        ->and($guest->fresh()->access_code)->toHaveLength(12);

    // Edit manual (termasuk mengosongkan phone)
    $this->patchJson(route('events.guests.update', [$event, $guest]), [
        'name' => 'Budi Santoso',
        'phone' => '+62812-3456-0002',
        'pax_allocated' => 3,
        'category' => 'VIP',
        'guest_note' => 'Butuh meja khusus keluarga',
    ])->assertOk();

    $guest->refresh();
    expect($guest->name)->toBe('Budi Santoso')
        ->and($guest->phone)->toBe('6281234560002')
        ->and($guest->pax_allocated)->toBe(3)
        ->and($guest->guest_note)->toBe('Butuh meja khusus keluarga');

    // Override melebihi pax_allocated saat max_allocation harus ditolak
    $this->patchJson(route('events.guests.override-status', [$event, $guest]), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'pax_confirmed' => 5,
    ])->assertUnprocessable();

    // Override valid -> tercatat di rsvp_logs dengan source = manual
    $this->patchJson(route('events.guests.override-status', [$event, $guest]), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'pax_confirmed' => 2,
        'note' => 'Tamu menghubungi EO langsung via telepon.',
    ])->assertOk();

    $guest->refresh();
    expect($guest->rsvp_status)->toBe(RsvpStatus::Attending)
        ->and($guest->pax_confirmed)->toBe(2)
        ->and($guest->rsvp_source)->toBe('manual')
        ->and($guest->responded_at)->not->toBeNull();

    $overrideLog = RsvpLog::where('guest_id', $guest->id)
        ->where('source', RsvpLogSource::Manual)
        ->latest('id')
        ->first();

    expect($overrideLog)->not->toBeNull()
        ->and($overrideLog->event_id)->toBe($event->id)
        ->and($overrideLog->from_rsvp_status)->toBe(RsvpStatus::Pending)
        ->and($overrideLog->to_rsvp_status)->toBe(RsvpStatus::Attending)
        ->and($overrideLog->to_pax_confirmed)->toBe(2)
        ->and($overrideLog->user_id)->toBe($user->id)
        ->and($overrideLog->note)->toBe('Tamu menghubungi EO langsung via telepon.');

    Log::shouldHaveReceived('info')->atLeast()->once();
});

test('admin can export excel containing guest names, phone numbers, and personal /i/ links', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create(['slug' => 'export-link-demo']);

    Guest::factory()->for($event)->create([
        'name' => 'Alya Link',
        'phone' => '6281234500001',
        'access_code' => 'ALYA12345678',
    ]);

    $response = $this->actingAs($user)
        ->get(route('events.exports.guest-links', $event));

    $response->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename=daftar-tamu-link-export-link-demo.xlsx');

    $rows = IOFactory::load($response->getFile()->getPathname())->getActiveSheet()->toArray();

    expect($rows[0])->toBe([
        'Nama',
        'Nomor WhatsApp',
        'Link Undangan',
        'Kategori',
        'Pax Alokasi',
        'Status Link',
        'Status RSVP',
    ])
        ->and($rows[1][0])->toBe('Alya Link')
        ->and($rows[1][1])->toBe('6281234500001')
        ->and($rows[1][2])->toBe(url('/i/export-link-demo?code=ALYA12345678'));
});
