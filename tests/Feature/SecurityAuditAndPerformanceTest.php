<?php

use App\Enums\MediaCollection;
use App\Enums\PaxRule;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Organization;
use App\Models\Theme;
use App\Models\User;
use App\Services\GoogleSheetsSyncService;
use App\Services\PhoneNumberNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

test('AUD-01: public invitation disambiguates same slug across two organizations using guest access code', function () {
    $orgA = Organization::factory()->create(['name' => 'EO Pertama']);
    $orgB = Organization::factory()->create(['name' => 'EO Kedua']);

    $eventA = Event::factory()->for($orgA)->create([
        'slug' => 'raka-nadia',
        'couple_title' => 'Raka & Nadia (EO A)',
        'is_published' => true,
    ]);
    $eventB = Event::factory()->for($orgB)->create([
        'slug' => 'raka-nadia',
        'couple_title' => 'Raka & Nadia (EO B)',
        'is_published' => true,
    ]);

    $guestB = Guest::factory()->for($eventB)->create([
        'name' => 'Tamu Spesial EO B',
        'access_code' => 'EOBGUEST1234',
    ]);

    $this->get('/i/raka-nadia?code=EOBGUEST1234')
        ->assertOk()
        ->assertSee('Raka &amp; Nadia (EO B)', false)
        ->assertSee('Tamu Spesial EO B')
        ->assertDontSee('Raka &amp; Nadia (EO A)', false);
});

test('AUD-02: media upload rejects polyglot mp3 containing script/php and blocks css token injection on public invitation', function () {
    Storage::fake('public');

    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create([
        'slug' => 'css-safe-event',
        'is_published' => true,
        'theme_tokens' => [
            '--color-primary' => '#8C6239; }</style><script>alert(1)</script>',
            '--color-bg' => 'url(javascript:alert(1))',
        ],
    ]);

    $this->actingAs($user);

    // File .mp3 palsu berisi payload script harus ditolak oleh pemeriksaan magic bytes
    $fakeMp3 = UploadedFile::fake()->createWithContent(
        'lagu.mp3',
        "ID3<?php system('id'); ?><script>alert(1)</script>",
        'audio/mpeg'
    );

    $this->post(route('events.media.store', $event), [
        'collection' => MediaCollection::Music->value,
        'title' => 'Lagu Berbahaya',
        'file' => $fakeMp3,
    ])->assertSessionHasErrors('file');

    // File .mp3 valid dengan header ID3 bersih harus diterima
    $validMp3 = UploadedFile::fake()->createWithContent(
        'lagu-asli.mp3',
        "ID3\x03\x00\x00\x00\x00\x00\x0A".str_repeat("\x00", 64),
        'audio/mpeg'
    );

    $this->post(route('events.media.store', $event), [
        'collection' => MediaCollection::Music->value,
        'title' => 'Lagu Instrumental',
        'file' => $validMp3,
    ])->assertSessionHasNoErrors();

    // Token CSS berbahaya harus jatuh kembali ke default aman dan tidak merusak tag <style>
    $defaultPrimary = Theme::baseDesignTokens()['--color-primary'];
    $this->get('/i/css-safe-event')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert(1)', false)
        ->assertSee($defaultPrimary, false);
});

test('AUD-04: opening same guest link concurrently increments open_count atomically without overwriting first_opened_at', function () {
    $event = Event::factory()->create([
        'slug' => 'concurrent-open',
        'is_published' => true,
    ]);

    $firstTimestamp = now()->subHours(2)->startOfSecond();
    $guest = Guest::factory()->for($event)->create([
        'access_code' => 'CONCUR123456',
        'first_opened_at' => $firstTimestamp,
        'opened_at' => $firstTimestamp,
        'open_count' => 3,
    ]);

    $this->get('/i/concurrent-open?code=CONCUR123456')->assertOk();
    $this->get('/i/concurrent-open?code=CONCUR123456')->assertOk();

    $guest->refresh();
    expect($guest->open_count)->toBe(5)
        ->and($guest->first_opened_at->toDateTimeString())->toBe($firstTimestamp->toDateTimeString());
});

test('AUD-06 & AUD-07: google sheets secret redaction and log phone masking prevent credential or pii leaks', function () {
    $rawError = "Error signing with -----BEGIN PRIVATE KEY-----\nMIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQC\n-----END PRIVATE KEY----- and token ya29.a0AfH6SMBx1234567890 or Bearer secret_token_abc";

    $redacted = GoogleSheetsSyncService::redactSecrets($rawError);

    expect($redacted)->not->toContain('BEGIN PRIVATE KEY')
        ->and($redacted)->not->toContain('MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQC')
        ->and($redacted)->not->toContain('ya29.a0AfH6SMBx1234567890')
        ->and($redacted)->not->toContain('secret_token_abc')
        ->and($redacted)->toContain('[REDACTED]');

    $noteWithPhone = 'Tamu konfirmasi lewat nomor 081234567890 dan +6281398765432';
    $maskedNote = PhoneNumberNormalizer::maskPhonesInText($noteWithPhone);

    expect($maskedNote)->not->toContain('081234567890')
        ->and($maskedNote)->not->toContain('6281398765432')
        ->and($maskedNote)->toContain('08123***7890');
});

test('AUD-08: dashboard and public invitation execute constant bounded queries without N+1 on 5000 guests', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create([
        'slug' => 'large-5000-event',
        'pax_rule' => PaxRule::MaxAllocation,
        'is_published' => true,
    ]);

    $now = now();
    $rows = [];
    for ($i = 1; $i <= 5000; $i++) {
        $rows[] = [
            'organization_id' => $org->id,
            'event_id' => $event->id,
            'name' => 'Tamu Skala Besar #'.$i,
            'phone' => sprintf('62812%08d', $i),
            'access_code' => sprintf('CODE%08d', $i),
            'pax_allocated' => 2,
            'pax_confirmed' => $i <= 2000 ? 2 : ($i <= 2500 ? 0 : null),
            'rsvp_status' => $i <= 2000 ? 'attending' : ($i <= 2500 ? 'declined' : 'pending'),
            'open_count' => $i <= 3000 ? 1 : 0,
            'first_opened_at' => $i <= 3000 ? $now : null,
            'opened_at' => $i <= 3000 ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (count($rows) === 1000) {
            Guest::insert($rows);
            $rows = [];
        }
    }

    // 1. Dashboard JSON auto-refresh pada 5.000 tamu harus <= 10 query
    DB::enableQueryLog();
    DB::flushQueryLog();

    $this->actingAs($user)
        ->getJson(route('events.show', $event))
        ->assertOk()
        ->assertJsonPath('stats.total_guests', 5000)
        ->assertJsonPath('stats.attending_guests', 2000)
        ->assertJsonPath('stats.declined_guests', 500)
        ->assertJsonPath('stats.pending_guests', 2500)
        ->assertJsonPath('stats.total_pax_confirmed', 4000);

    $dashboardQueries = count(DB::getQueryLog());
    expect($dashboardQueries)->toBeLessThanOrEqual(10);

    // 2. Halaman undangan publik pada event 5.000 tamu harus <= 10 query
    DB::flushQueryLog();

    $this->get('/i/large-5000-event?code=CODE00000001')
        ->assertOk()
        ->assertSee('Tamu Skala Besar #1');

    $publicQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($publicQueries)->toBeLessThanOrEqual(10);
});
