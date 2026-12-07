<?php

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
