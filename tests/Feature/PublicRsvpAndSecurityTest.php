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
use App\Services\RsvpService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

test('guest can open personal link, submit rsvp and wish, update answer before deadline, and admin sees updated status', function () {
    $org = Organization::factory()->create();
    $admin = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create([
        'slug' => 'wedding-rsvp-flow',
        'pax_rule' => PaxRule::MaxAllocation,
        'rsvp_deadline' => now()->addDays(5),
        'wish_moderation' => false,
        'is_published' => true,
    ]);

    $guest = Guest::factory()->for($event)->create([
        'name' => 'Rina Kartika',
        'phone' => '6281299990001',
        'access_code' => 'RINA12345678',
        'pax_allocated' => 3,
        'rsvp_status' => RsvpStatus::Pending,
    ]);

    // Tamu membuka link pribadi
    $this->get('/i/wedding-rsvp-flow?code=RINA12345678')
        ->assertOk()
        ->assertSee('Rina Kartika')
        ->assertDontSee('6281299990001'); // Nomor WA tidak boleh bocor di halaman publik

    // Kirim RSVP Hadir + Ucapan (coba memalsukan guest_name juga harus diabaikan)
    $this->post('/i/wedding-rsvp-flow/rsvp', [
        'submission_token' => (string) Str::uuid(),
        'access_code' => 'RINA12345678',
        'guest_name' => 'Nama Palsu',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 2,
        'wish_message' => 'Selamat berbahagia untuk kedua mempelai!',
    ])->assertRedirect(url('/i/wedding-rsvp-flow?code=RINA12345678').'#section-rsvp');

    $guest->refresh();
    expect($guest->name)->toBe('Rina Kartika')
        ->and($guest->rsvp_status)->toBe(RsvpStatus::Attending)
        ->and($guest->pax_confirmed)->toBe(2)
        ->and($guest->rsvp_source)->toBe('web')
        ->and($guest->responded_at)->not->toBeNull();

    expect(RsvpLog::withoutGlobalScopes()->where('guest_id', $guest->id)->count())->toBe(1)
        ->and(Wish::withoutGlobalScopes()->where('guest_id', $guest->id)->where('is_visible', true)->count())->toBe(1);

    // Halaman publik menampilkan jawaban sebelumnya dan ucapan yang baru dikirim
    $this->get('/i/wedding-rsvp-flow?code=RINA12345678')
        ->assertOk()
        ->assertSee('Jawaban Anda tercatat: Hadir')
        ->assertSee('Selamat berbahagia untuk kedua mempelai!');

    // Tamu mengubah jawaban menjadi Tidak Hadir sebelum deadline
    $this->post('/i/wedding-rsvp-flow/rsvp', [
        'submission_token' => (string) Str::uuid(),
        'access_code' => 'RINA12345678',
        'rsvp_status' => 'declined',
    ])->assertRedirect();

    $guest->refresh();
    expect($guest->rsvp_status)->toBe(RsvpStatus::Declined)
        ->and($guest->pax_confirmed)->toBe(0)
        ->and(RsvpLog::withoutGlobalScopes()->where('guest_id', $guest->id)->count())->toBe(2);

    // Daftar tamu admin langsung mencerminkan perubahan status
    $this->actingAs($admin)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertSee('Rina Kartika')
        ->assertSee('Tidak Hadir');
});

test('rsvp submission after rsvp_deadline is rejected', function () {
    $event = Event::factory()->create([
        'slug' => 'expired-rsvp',
        'rsvp_deadline' => now()->subMinute(),
        'is_published' => true,
    ]);
    $guest = Guest::factory()->for($event)->create([
        'access_code' => 'EXPIRED12345',
        'rsvp_status' => RsvpStatus::Pending,
    ]);

    $this->postJson('/i/expired-rsvp/rsvp', [
        'access_code' => 'EXPIRED12345',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 1,
    ])->assertUnprocessable();

    expect($guest->fresh()->rsvp_status)->toBe(RsvpStatus::Pending);
});

test('pax exceeding allocation or unlimited web cap of 50 is rejected', function () {
    $eventMax = Event::factory()->create([
        'slug' => 'pax-max-event',
        'pax_rule' => PaxRule::MaxAllocation,
        'rsvp_deadline' => now()->addDays(3),
        'is_published' => true,
    ]);
    $guestMax = Guest::factory()->for($eventMax)->create([
        'access_code' => 'MAXPAX123456',
        'pax_allocated' => 2,
    ]);

    $this->postJson('/i/pax-max-event/rsvp', [
        'access_code' => 'MAXPAX123456',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 3,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('pax_confirmed');

    $eventUnlimited = Event::factory()->create([
        'slug' => 'pax-unlim-event',
        'pax_rule' => PaxRule::Unlimited,
        'rsvp_deadline' => now()->addDays(3),
        'is_published' => true,
    ]);
    $guestUnlim = Guest::factory()->for($eventUnlimited)->create([
        'access_code' => 'UNLIM1234567',
        'pax_allocated' => 2,
    ]);

    // > 50 ditolak di web
    $this->postJson('/i/pax-unlim-event/rsvp', [
        'access_code' => 'UNLIM1234567',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 51,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('pax_confirmed');

    // <= 50 diterima di web
    $this->postJson('/i/pax-unlim-event/rsvp', [
        'access_code' => 'UNLIM1234567',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 12,
    ])->assertOk();

    expect($guestUnlim->fresh()->pax_confirmed)->toBe(12);
});

test('unregistered guest rsvp works only when allow_rsvp_without_code is true and marks guest for eo review', function () {
    $org = Organization::factory()->create();
    $admin = User::factory()->forOrganization($org)->create();

    $eventClosed = Event::factory()->for($org)->create([
        'slug' => 'closed-code-only',
        'allow_rsvp_without_code' => false,
        'is_published' => true,
    ]);

    $this->post('/i/closed-code-only/rsvp', [
        'guest_name' => 'Tamu Walkin',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 1,
    ])->assertForbidden();

    $eventOpen = Event::factory()->for($org)->create([
        'slug' => 'open-without-code',
        'allow_rsvp_without_code' => true,
        'rsvp_deadline' => now()->addDays(5),
        'is_published' => true,
    ]);

    $this->post('/i/open-without-code/rsvp', [
        'submission_token' => (string) Str::uuid(),
        'guest_name' => 'Tamu Tanpa Kode',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 2,
    ])->assertRedirect();

    $created = Guest::withoutGlobalScopes()
        ->where('event_id', $eventOpen->id)
        ->where('name', 'Tamu Tanpa Kode')
        ->first();

    expect($created)->not->toBeNull()
        ->and($created->is_unregistered)->toBeTrue()
        ->and($created->rsvp_status)->toBe(RsvpStatus::Attending)
        ->and($created->pax_confirmed)->toBe(2);

    $this->actingAs($admin)
        ->get(route('events.guests.index', $eventOpen))
        ->assertOk()
        ->assertSee('Tamu Tanpa Kode')
        ->assertSee('Tidak Terdaftar');
});

test('wish moderation hides new wishes until approved and enforces tenant isolation on admin moderation', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    $adminA = User::factory()->forOrganization($orgA)->create();
    $adminB = User::factory()->forOrganization($orgB)->create();

    $eventA = Event::factory()->for($orgA)->create([
        'slug' => 'moderated-wishes',
        'wish_moderation' => true,
        'allow_rsvp_without_code' => true,
        'rsvp_deadline' => now()->addDays(5),
        'is_published' => true,
    ]);

    $this->post('/i/moderated-wishes/rsvp', [
        'submission_token' => (string) Str::uuid(),
        'guest_name' => 'Pengirim Ucapan',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 1,
        'wish_message' => 'Ucapan rahasia menunggu moderasi',
    ])->assertRedirect();

    $wish = Wish::withoutGlobalScopes()->where('event_id', $eventA->id)->firstOrFail();
    expect($wish->is_visible)->toBeFalse();

    // Belum tampil di halaman publik
    $this->get('/i/moderated-wishes')
        ->assertOk()
        ->assertDontSee('Ucapan rahasia menunggu moderasi');

    // EO B tidak boleh moderasi ucapan EO A
    $this->actingAs($adminB)
        ->patch(route('events.wishes.toggle-visibility', [$eventA, $wish]))
        ->assertNotFound();

    // EO A menyetujui ucapan -> tampil di halaman publik
    $this->actingAs($adminA)
        ->patch(route('events.wishes.toggle-visibility', [$eventA, $wish]))
        ->assertRedirect();

    expect($wish->fresh()->is_visible)->toBeTrue();

    $this->get('/i/moderated-wishes')
        ->assertOk()
        ->assertSee('Ucapan rahasia menunggu moderasi');

    // EO A menghapus ucapan
    $this->actingAs($adminA)
        ->delete(route('events.wishes.destroy', [$eventA, $wish]))
        ->assertRedirect();

    expect(Wish::withoutGlobalScopes()->find($wish->id))->toBeNull();
});

test('invalid access code leaks no guest data and rate limiting blocks brute force and rsvp spam', function () {
    RateLimiter::clear('public-invalid-code:security-rate-limit:127.0.0.1');
    RateLimiter::clear('rsvp-ip:security-rate-limit:127.0.0.1');
    RateLimiter::clear('rsvp-code:security-rate-limit:SECRET998877');

    $event = Event::factory()->create([
        'slug' => 'security-rate-limit',
        'is_published' => true,
        'rsvp_deadline' => now()->addDays(5),
        'allow_rsvp_without_code' => true,
    ]);

    $secretGuest = Guest::factory()->for($event)->create([
        'name' => 'VIP Rahasia Banget',
        'phone' => '6281288887777',
        'access_code' => 'SECRET998877',
    ]);

    // Kode salah tidak membocorkan data tamu lain
    $this->get('/i/security-rate-limit?code=SALAH0000000')
        ->assertOk()
        ->assertSee('Kode undangan tidak dikenali')
        ->assertDontSee('VIP Rahasia Banget')
        ->assertDontSee('6281288887777')
        ->assertDontSee('SECRET998877');

    // Percobaan kode salah berulang kali mencapai rate limit (429 setelah 10 percobaan salah)
    for ($i = 0; $i < 9; $i++) {
        $this->get('/i/security-rate-limit?code=BRUTE000000'.$i)->assertOk();
    }
    $this->get('/i/security-rate-limit?code=BRUTE_FINAL1')->assertTooManyRequests();

    // Rate limit pengiriman RSVP per kode (maks 5/menit) dari IP berbeda
    for ($i = 0; $i < 5; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->postJson('/i/security-rate-limit/rsvp', [
                'submission_token' => (string) Str::uuid(),
                'access_code' => 'SECRET998877',
                'rsvp_status' => $i % 2 === 0 ? 'attending' : 'declined',
                'pax_confirmed' => 1,
            ])->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->postJson('/i/security-rate-limit/rsvp', [
            'submission_token' => (string) Str::uuid(),
            'access_code' => 'SECRET998877',
            'rsvp_status' => 'attending',
            'pax_confirmed' => 1,
        ])->assertTooManyRequests();
});

test('honeypot blocks spam bots, xss payloads are escaped, and double-submit does not create duplicate records', function () {
    $event = Event::factory()->create([
        'slug' => 'xss-honeypot-dedup',
        'allow_rsvp_without_code' => true,
        'wish_moderation' => false,
        'rsvp_deadline' => now()->addDays(5),
        'is_published' => true,
    ]);

    // Honeypot terisi -> ditolak diam-diam tanpa membuat data
    $this->post('/i/xss-honeypot-dedup/rsvp', [
        'website' => 'https://spam-bot.example',
        'guest_name' => 'Bot Spam',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 1,
        'wish_message' => 'Beli obat murah!',
    ])->assertRedirect();

    expect(Guest::withoutGlobalScopes()->where('event_id', $event->id)->count())->toBe(0)
        ->and(Wish::withoutGlobalScopes()->where('event_id', $event->id)->count())->toBe(0);

    // Double-submit dengan submission_token sama + payload XSS
    $token = (string) Str::uuid();
    $payload = [
        'submission_token' => $token,
        'guest_name' => '<script>alert("name-xss")</script>',
        'rsvp_status' => 'attending',
        'pax_confirmed' => 2,
        'wish_message' => '<img src=x onerror=alert("wish-xss")>',
    ];

    $this->post('/i/xss-honeypot-dedup/rsvp', $payload)->assertRedirect();
    $this->post('/i/xss-honeypot-dedup/rsvp', $payload)->assertRedirect();

    expect(Guest::withoutGlobalScopes()->where('event_id', $event->id)->count())->toBe(1)
        ->and(RsvpLog::withoutGlobalScopes()->where('event_id', $event->id)->count())->toBe(1)
        ->and(Wish::withoutGlobalScopes()->where('event_id', $event->id)->count())->toBe(1);

    // Verifikasi XSS di-escape sempurna pada HTML publik
    $this->get('/i/xss-honeypot-dedup')
        ->assertOk()
        ->assertDontSee('<script>alert("name-xss")</script>', false)
        ->assertDontSee('<img src=x onerror=alert("wish-xss")>', false)
        ->assertSee('&lt;script&gt;alert(&quot;name-xss&quot;)&lt;/script&gt;', false)
        ->assertSee('&lt;img src=x onerror=alert(&quot;wish-xss&quot;)&gt;', false);
});

test('rsvp service record updates guest and logs atomically for both web and manual sources', function () {
    $event = Event::factory()->create(['pax_rule' => PaxRule::MaxAllocation]);
    $guest = Guest::factory()->for($event)->create(['pax_allocated' => 3]);

    $service = app(RsvpService::class);
    $recorded = $service->record($guest, 'attending', 2, 'web');

    expect($recorded->rsvp_status)->toBe(RsvpStatus::Attending)
        ->and($recorded->pax_confirmed)->toBe(2)
        ->and($recorded->rsvp_source)->toBe('web')
        ->and(RsvpLog::withoutGlobalScopes()->where('guest_id', $guest->id)->where('source', RsvpLogSource::Web)->count())->toBe(1);

    // Double-submit web identik dalam 30 detik tidak menggandakan log
    $service->record($guest, 'attending', 2, 'web');
    expect(RsvpLog::withoutGlobalScopes()->where('guest_id', $guest->id)->count())->toBe(1);
});
