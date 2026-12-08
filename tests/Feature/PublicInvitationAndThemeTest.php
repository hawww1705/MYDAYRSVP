<?php

use App\Enums\AnimationTemplate;
use App\Enums\InvitationMode;
use App\Enums\MediaCollection;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Media;
use App\Models\Organization;
use App\Models\Theme;
use App\Models\User;
use App\Models\Wish;
use App\Services\ThemePaletteService;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('public invitation resolves /i/{slug}?code=..., greets guest, and tracks first_opened_at, last_opened_at, and open_count', function () {
    $org = Organization::factory()->create();
    $theme = Theme::factory()->create([
        'default_tokens' => [
            '--color-primary' => '#8A1538',
            '--color-accent' => '#D4AF37',
            '--color-bg' => '#2A0A10',
            '--color-surface' => '#3A1219',
            '--color-text' => '#FAF4EE',
            '--color-muted' => '#D6C3BA',
            '--color-overlay' => 'rgba(20, 4, 7, 0.72)',
            '--font-heading' => "'Playfair Display', Georgia, serif",
            '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
            '--radius' => '1rem',
        ],
    ]);

    $event = Event::factory()->for($org)->create([
        'theme_id' => $theme->id,
        'slug' => 'pernikahan-doni-sinta',
        'couple_title' => 'Doni & Sinta',
        'is_published' => true,
        'allow_rsvp_without_code' => false,
    ]);

    $guest = Guest::factory()->for($event)->create([
        'name' => 'Pak Hendro',
        'access_code' => 'HENDRO123456',
        'first_opened_at' => null,
        'last_opened_at' => null,
        'open_count' => 0,
    ]);

    Wish::factory()->for($event)->create([
        'sender_name' => 'Sahabat Kampus',
        'message' => 'Semoga langgeng selamanya!',
        'is_approved' => true,
    ]);

    $this->get('/i/pernikahan-doni-sinta?code=HENDRO123456')
        ->assertOk()
        ->assertSee('Doni &amp; Sinta', false)
        ->assertSee('Kepada Yth.')
        ->assertSee('Pak Hendro')
        ->assertSee('#8A1538')
        ->assertSee('Semoga langgeng selamanya!')
        ->assertSee('lg:fixed lg:inset-y-0 lg:left-0 lg:right-[460px]', false)
        ->assertSee('lg:ml-auto lg:w-[460px]', false)
        ->assertSee('snap-y snap-mandatory', false)
        ->assertSee('min-h-full min-h-dvh w-full snap-start snap-always', false)
        ->assertSee('data-page-section="true"', false)
        ->assertSee('this.handleWheel(e)', false)
        ->assertSee('this.handleTouchEnd(e)', false)
        ->assertSee('x-show="!opened"', false)
        ->assertDontSee('>Scroll<', false)
        ->assertDontSee('>Lanjut<', false);

    $guest->refresh();
    expect($guest->open_count)->toBe(1)
        ->and($guest->first_opened_at)->not->toBeNull()
        ->and($guest->last_opened_at)->not->toBeNull();

    // Kunjungan kedua menambah open_count tanpa mengubah first_opened_at
    $firstOpen = $guest->first_opened_at->toDateTimeString();
    $this->get('/i/pernikahan-doni-sinta?code=HENDRO123456')->assertOk();

    expect($guest->fresh()->open_count)->toBe(2)
        ->and($guest->fresh()->first_opened_at->toDateTimeString())->toBe($firstOpen);
});

test('public invitation without code shows general mode and enforces allow_rsvp_without_code', function () {
    $org = Organization::factory()->create();
    $event = Event::factory()->for($org)->create([
        'slug' => 'nikah-umum',
        'is_published' => true,
        'allow_rsvp_without_code' => false,
    ]);

    $this->get('/i/nikah-umum')
        ->assertOk()
        ->assertSee('Bapak/Ibu/Saudara/i')
        ->assertSee('hanya tersedia melalui link undangan pribadi');

    $event->update(['allow_rsvp_without_code' => true]);

    $this->get('/i/nikah-umum')
        ->assertOk()
        ->assertSee('name="guest_name"', false)
        ->assertSee('Kirim Konfirmasi RSVP');
});

test('public invitation calendar endpoint returns valid ics download', function () {
    $event = Event::factory()->create([
        'slug' => 'ics-demo',
        'couple_title' => 'Ardi & Bella',
        'is_published' => true,
    ]);

    $this->get('/i/ics-demo/calendar.ics')
        ->assertOk()
        ->assertHeader('content-type', 'text/calendar; charset=utf-8')
        ->assertSee('BEGIN:VCALENDAR', false)
        ->assertSee('Ardi & Bella', false);
});

test('theme studio derives palette, evaluates wcag aa contrast, duplicates preset, and switches event theme immediately', function () {
    $paletteService = app(ThemePaletteService::class);
    $derived = $paletteService->deriveFromBaseColors('#4C6B53', '#92AC96', '#F2F5F1');
    $contrast = $paletteService->evaluateContrast($derived);

    expect($derived)->toHaveKeys(['--color-surface', '--color-muted', '--color-text', '--color-overlay'])
        ->and($contrast['text_on_bg']['passes_aa'])->toBeTrue();

    $lowContrast = $paletteService->evaluateContrast([
        '--color-bg' => '#FFFFFF',
        '--color-surface' => '#FFFFFF',
        '--color-text' => '#CCCCCC',
        '--color-primary' => '#DDDDDD',
        '--color-overlay' => 'rgba(255,255,255,0.2)',
    ]);
    expect($lowContrast['text_on_bg']['passes_aa'])->toBeFalse();

    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $preset = Theme::factory()->create([
        'organization_id' => null,
        'is_preset' => true,
        'name' => 'Navy dan Emas',
        'default_tokens' => [
            '--color-primary' => '#C9A24B',
            '--color-bg' => '#0E1A2B',
            '--color-surface' => '#16263E',
            '--color-text' => '#F8FAFC',
            '--color-muted' => '#B6C2D2',
            '--color-accent' => '#E4C87D',
            '--color-overlay' => 'rgba(10, 18, 32, 0.74)',
            '--font-heading' => "'DM Serif Display', Georgia, serif",
            '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
            '--radius' => '0.875rem',
        ],
    ]);
    $event = Event::factory()->for($org)->create(['slug' => 'tema-live', 'is_published' => true]);

    $this->actingAs($user);

    // Duplikasi preset menjadi tema organisasi
    $this->post(route('themes.duplicate', $preset))
        ->assertRedirect(route('themes.index'));

    $orgTheme = Theme::where('organization_id', $org->id)->first();
    expect($orgTheme)->not->toBeNull()
        ->and($orgTheme->is_preset)->toBeFalse();

    // Terapkan tema + warna kustom ke event -> halaman publik langsung berubah CSS variables-nya
    $this->patch(route('events.editor.theme', $event), [
        'theme_id' => $orgTheme->id,
        'theme_tokens' => [
            '--color-primary' => '#B8860B',
        ],
    ])->assertRedirect();

    $this->get('/i/tema-live')
        ->assertOk()
        ->assertSee('#0E1A2B')
        ->assertSee('#B8860B');
});

test('event editor updates sections, converts uploaded images to webp, rejects svg uploads, and manages music', function () {
    Storage::fake('public');

    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create();

    $this->actingAs($user);

    // Update konten & urutan section (matikan gift)
    $this->patch(route('events.editor.content', $event), [
        'couple_title' => 'Tari & Galih',
        'monogram' => 'T & G',
        'hashtag' => '#TariGalih2026',
        'quote' => 'Cinta adalah doa yang terjawab.',
        'is_published' => true,
        'allow_rsvp_without_code' => false,
        'wish_moderation' => true,
        'sections' => [
            ['key' => 'cover', 'enabled' => '1'],
            ['key' => 'gift', 'enabled' => '0'],
            ['key' => 'closing', 'enabled' => '1'],
        ],
        'sessions' => [
            ['title' => 'Akad Pagi', 'date' => '2026-12-12', 'start_time' => '08:00', 'venue' => 'Masjid Agung'],
        ],
    ])->assertRedirect();

    $event->refresh();
    expect($event->couple_title)->toBe('Tari & Galih')
        ->and($event->wish_moderation)->toBeTrue()
        ->and(collect($event->resolvedSections())->firstWhere('key', 'gift')['enabled'])->toBeFalse();

    // Upload PNG -> harus terkompres jadi WebP + varian responsif
    $pngFile = UploadedFile::fake()->image('galeri.png', 1800, 1200);
    $this->post(route('events.media.store', $event), [
        'collection' => MediaCollection::Gallery->value,
        'file' => $pngFile,
        'caption' => 'Prewedding',
    ])->assertRedirect();

    $media = Media::where('event_id', $event->id)->first();
    expect($media)->not->toBeNull()
        ->and($media->mime_type)->toBe('image/webp')
        ->and($media->file_path)->toEndWith('.webp');
    Storage::disk('public')->assertExists($media->file_path);

    // Upload SVG berbahaya harus ditolak!
    $svgFile = UploadedFile::fake()->createWithContent('evil.svg', '<svg><script>alert(1)</script></svg>', 'image/svg+xml');
    $this->post(route('events.media.store', $event), [
        'collection' => MediaCollection::Cover->value,
        'file' => $svgFile,
    ])->assertSessionHasErrors('file');

    // URL media publik harus mengikuti host request saat ini (bukan terpaku pada APP_URL)
    expect($media->url())->toContain('/storage/'.$media->file_path)
        ->and($media->thumbnailUrl())->toContain('/storage/events/');
});

test('post too large exception renders graceful response and editor enables client-side image compression', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create();

    $this->actingAs($user)
        ->get(route('events.editor.show', ['event' => $event, 'panel' => 'media']))
        ->assertOk()
        ->assertSee('submitImageUpload($event)', false);

    // Simulasikan endpoint ber-session melempar PostTooLargeException
    Route::middleware('web')->post('/_test-post-too-large', function () {
        throw new PostTooLargeException('The POST data is too large.');
    });

    $expectedReferer = url('/events/'.$event->id.'/editor?panel=media');

    $this->withHeader('Referer', $expectedReferer)
        ->post('/_test-post-too-large')
        ->assertRedirect($expectedReferer)
        ->assertSessionHasErrors('file');

    $this->postJson('/_test-post-too-large')
        ->assertStatus(413)
        ->assertJsonStructure(['message']);

    // Uji cabang tanpa session (persis seperti ValidatePostSize global middleware)
    $rawRequest = Request::create(
        '/events/'.$event->id.'/media',
        'POST',
        server: ['HTTP_HOST' => 'localhost', 'HTTP_REFERER' => 'http://localhost/events/'.$event->id.'/editor?panel=media']
    );
    $rendered = app(ExceptionHandler::class)
        ->render($rawRequest, new PostTooLargeException('Too large'));
    expect($rendered->getStatusCode())->toBe(413)
        ->and($rendered->getContent())->toContain('Ukuran File Terlalu Besar')
        ->and($rendered->getContent())->toContain('/events/'.$event->id.'/editor?panel=media');
});

test('trust proxies preserves https scheme for assets and routes behind reverse proxy', function () {
    $response = $this->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'mydayrsvp-production.up.railway.app',
        'X-Forwarded-Port' => '443',
    ])->get('/login');

    $response->assertOk()
        ->assertSee('https://mydayrsvp-production.up.railway.app/build/assets/', false)
        ->assertSee('action="https://mydayrsvp-production.up.railway.app/login"', false)
        ->assertDontSee('http://mydayrsvp-production.up.railway.app', false);
});

test('invalid theme color tokens such as dash fall back to readable default surface color', function () {
    $event = Event::factory()->create([
        'slug' => 'safe-surface-token',
        'is_published' => true,
        'theme_tokens' => [
            '--color-surface' => '-',
            '--color-primary' => '#9E5A63',
        ],
    ]);

    $this->get('/i/safe-surface-token')
        ->assertOk()
        ->assertSee('--color-surface: #FFFFFF;', false)
        ->assertDontSee('--color-surface: -;', false);
});

test('event supports switching between standard and animated invitation mode with 4 animation templates and clean branding', function () {
    $org = Organization::factory()->create();
    $admin = User::factory()->forOrganization($org)->create();

    // 1. Buat event baru langsung dalam mode Animasi + template Retro Pastel Pop melalui form event
    $this->actingAs($admin)
        ->post(route('events.store'), [
            'name' => 'Pernikahan Vino & Ivelle',
            'slug' => 'vino-ivelle-animasi',
            'groom_name' => 'Vino',
            'bride_name' => 'Ivelle',
            'event_date' => now()->addWeeks(4)->format('Y-m-d\TH:i'),
            'pax_rule' => 'max_allocation',
            'invitation_mode' => InvitationMode::Animated->value,
            'animation_template' => AnimationTemplate::RetroPastelPop->value,
            'is_published' => true,
        ])
        ->assertRedirect();

    $event = Event::withoutGlobalScopes()->where('slug', 'vino-ivelle-animasi')->firstOrFail();
    expect($event->invitation_mode)->toBe(InvitationMode::Animated)
        ->and($event->animation_template)->toBe(AnimationTemplate::RetroPastelPop)
        ->and($event->isAnimatedInvitation())->toBeTrue();

    // Tambahkan foto mempelai agar bingkai perangko / arch teruji
    Media::withoutGlobalScopes()->create([
        'organization_id' => $org->id,
        'event_id' => $event->id,
        'type' => 'image',
        'collection' => MediaCollection::Groom,
        'disk' => 'public',
        'file_path' => 'demo/groom-raka.webp',
        'mime_type' => 'image/webp',
        'file_size' => 1024,
        'sort_order' => 1,
    ]);

    // 2. Halaman publik mode Animasi memuat template Retro Pastel Pop (bingkai perangko + aset folder retro-pastel-pop)
    $this->get('/i/vino-ivelle-animasi')
        ->assertOk()
        ->assertSee('data-invitation-mode="animated"', false)
        ->assertSee('data-animation-template="retro-pastel-pop"', false)
        ->assertSee('inv-animated inv-tpl-retro-pastel-pop', false)
        ->assertSee('images/templates/retro-pastel-pop/side-left.webp', false)
        ->assertSee('images/templates/retro-pastel-pop/bottom-scene.webp', false)
        ->assertSee('images/templates/retro-pastel-pop/top-ornament.webp', false)
        ->assertSee('inv-stamp-frame', false)
        ->assertSee('inv-bg-kenburns', false)
        ->assertSee('inv-curtain-left', false)
        ->assertSee('inv-petal', false)
        ->assertSee('inv-btn-shimmer', false)
        ->assertSee('inv-vinyl-disc', false)
        ->assertSee('setupSectionAnimations()', false)
        ->assertSee('min-h-full min-h-dvh w-full snap-start snap-always', false)
        ->assertDontSee('Katsudoto')
        ->assertDontSee('katsudoto');

    // 3. Editor Tema menampilkan 4 template animasi & bebas dari label merek eksternal
    $this->actingAs($admin)
        ->get(route('events.editor.show', ['event' => $event, 'panel' => 'theme']))
        ->assertOk()
        ->assertSee('Undangan Standard')
        ->assertSee('Undangan Animasi')
        ->assertSee('Pilihan Template Animasi')
        ->assertSee('Vintage Garden')
        ->assertSee('Coquette Sketch')
        ->assertSee('Fairytale Chateau')
        ->assertSee('Retro Pastel Pop')
        ->assertDontSee('Katsudoto')
        ->assertDontSee('katsudoto');

    // 4. Pindah ke template Fairytale Chateau (bingkai rococo + merpati putih)
    $this->actingAs($admin)
        ->patch(route('events.editor.theme', $event), [
            'theme_id' => null,
            'invitation_mode' => InvitationMode::Animated->value,
            'animation_template' => AnimationTemplate::FairytaleChateau->value,
        ])
        ->assertRedirect();

    expect($event->fresh()->animation_template)->toBe(AnimationTemplate::FairytaleChateau);

    $this->get('/i/vino-ivelle-animasi')
        ->assertOk()
        ->assertSee('data-animation-template="fairytale-chateau"', false)
        ->assertSee('inv-rococo-frame', false)
        ->assertSee('inv-dove', false)
        ->assertSee('images/templates/fairytale-chateau/bottom-scene.webp', false);

    // 5. Pindah kembali ke Mode Standard tetap bersih tanpa ornamen/partikel/vinyl mode animasi
    $this->actingAs($admin)
        ->patch(route('events.editor.theme', $event), [
            'theme_id' => null,
            'invitation_mode' => InvitationMode::Standard->value,
            'animation_template' => AnimationTemplate::VintageGarden->value,
            'theme_tokens' => [
                '--color-primary' => '#8C6239',
            ],
        ])
        ->assertRedirect();

    expect($event->fresh()->invitation_mode)->toBe(InvitationMode::Standard);

    $this->get('/i/vino-ivelle-animasi')
        ->assertOk()
        ->assertSee('data-invitation-mode="standard"', false)
        ->assertSee('inv-standard', false)
        ->assertDontSee('inv-animated', false)
        ->assertDontSee('inv-bg-kenburns', false)
        ->assertDontSee('inv-curtain-left', false)
        ->assertDontSee('inv-butterfly', false)
        ->assertDontSee('inv-vinyl-disc', false);

    // 6. Nilai invitation_mode dan animation_template tidak valid ditolak validasi
    $this->actingAs($admin)
        ->patch(route('events.editor.theme', $event), [
            'invitation_mode' => 'invalid-mode',
            'animation_template' => 'non-existent-template',
        ])
        ->assertSessionHasErrors(['invitation_mode', 'animation_template']);
});
