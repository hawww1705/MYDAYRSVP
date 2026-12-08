<?php

namespace App\Models;

use App\Enums\AnimationTemplate;
use App\Enums\InvitationMode;
use App\Enums\PaxRule;
use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'theme_id',
        'invitation_mode',
        'animation_template',
        'animation_settings',
        'name',
        'groom_name',
        'bride_name',
        'couple_title',
        'slug',
        'event_date',
        'ceremony_date',
        'reception_date',
        'venue',
        'venue_address',
        'maps_url',
        'rsvp_deadline',
        'pax_rule',
        'allow_rsvp_without_code',
        'wish_moderation',
        'is_published',
        'theme_tokens',
        'content',
        'sections',
        'google_sheet_id',
        'google_sheet_tab',
        'sheets_enabled',
        'sheets_spreadsheet_id',
        'last_sheet_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'ceremony_date' => 'datetime',
            'reception_date' => 'datetime',
            'rsvp_deadline' => 'datetime',
            'pax_rule' => PaxRule::class,
            'invitation_mode' => InvitationMode::class,
            'animation_template' => AnimationTemplate::class,
            'allow_rsvp_without_code' => 'boolean',
            'wish_moderation' => 'boolean',
            'is_published' => 'boolean',
            'theme_tokens' => 'array',
            'animation_settings' => 'array',
            'content' => 'array',
            'sections' => 'array',
            'sheets_enabled' => 'boolean',
            'last_sheet_synced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Theme, $this>
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /**
     * @return HasMany<Guest, $this>
     */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * @return HasMany<ImportBatch, $this>
     */
    public function importBatches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }

    /**
     * @return HasMany<Media, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Wish, $this>
     */
    public function wishes(): HasMany
    {
        return $this->hasMany(Wish::class)->latest('id');
    }

    /**
     * @return HasMany<RsvpLog, $this>
     */
    public function rsvpLogs(): HasMany
    {
        return $this->hasMany(RsvpLog::class)->latest('id');
    }

    /**
     * Gabungkan CSS design tokens dari default tema + override khusus event ini.
     *
     * @return array<string, string>
     */
    public function resolvedThemeTokens(): array
    {
        $base = Theme::baseDesignTokens();

        // Pada Mode Undangan Animasi, palet warna & tipografi dikunci mengikuti template pilihan.
        if ($this->isAnimatedInvitation()) {
            return array_merge(
                $base,
                $this->resolvedAnimationTemplate()->defaultTokens()
            );
        }

        $themeDefaults = is_array($this->theme?->default_tokens) ? $this->theme->default_tokens : [];
        $eventOverrides = is_array($this->theme_tokens) ? $this->theme_tokens : [];

        return array_merge(
            $base,
            $themeDefaults,
            array_filter($eventOverrides, fn ($v) => is_string($v) && trim($v) !== '')
        );
    }

    /**
     * Definisi opsi pengaturan Slide Show & Efek Keluar Tulisan untuk Mode Undangan Animasi.
     *
     * @return array<string, mixed>
     */
    public static function defaultAnimationSettings(): array
    {
        return [
            'slide_transition' => 'fade',
            'auto_play_seconds' => 0,
            'bg_slideshow' => false,
            'bg_slideshow_seconds' => 5,
            'text_effect' => 'elegance',
            'text_speed' => 'normal',
        ];
    }

    /**
     * @return array{
     *     slide_transition: string,
     *     auto_play_seconds: int,
     *     bg_slideshow: bool,
     *     bg_slideshow_seconds: int,
     *     text_effect: string,
     *     text_speed: string
     * }
     */
    public function resolvedAnimationSettings(): array
    {
        $raw = is_array($this->animation_settings) ? $this->animation_settings : [];

        return self::sanitizeAnimationSettings($raw);
    }

    /**
     * @param  array<string, mixed>|null  $raw
     * @return array{
     *     slide_transition: string,
     *     auto_play_seconds: int,
     *     bg_slideshow: bool,
     *     bg_slideshow_seconds: int,
     *     text_effect: string,
     *     text_speed: string
     * }
     */
    public static function sanitizeAnimationSettings(?array $raw): array
    {
        $defaults = self::defaultAnimationSettings();
        $raw = is_array($raw) ? $raw : [];

        $transition = in_array($raw['slide_transition'] ?? '', ['fade', 'slide', 'zoom'], true)
            ? (string) $raw['slide_transition']
            : $defaults['slide_transition'];

        $autoPlayRaw = (int) ($raw['auto_play_seconds'] ?? $defaults['auto_play_seconds']);
        $autoPlay = in_array($autoPlayRaw, [0, 5, 8, 12], true) ? $autoPlayRaw : 0;

        $bgSlideshow = filter_var($raw['bg_slideshow'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $bgSecRaw = (int) ($raw['bg_slideshow_seconds'] ?? $defaults['bg_slideshow_seconds']);
        $bgSec = in_array($bgSecRaw, [4, 5, 6, 8], true) ? $bgSecRaw : 5;

        $textEffect = in_array($raw['text_effect'] ?? '', ['elegance', 'typewriter', 'zoom-pop', 'glide'], true)
            ? (string) $raw['text_effect']
            : $defaults['text_effect'];

        $textSpeed = in_array($raw['text_speed'] ?? '', ['fast', 'normal', 'slow'], true)
            ? (string) $raw['text_speed']
            : $defaults['text_speed'];

        return [
            'slide_transition' => $transition,
            'auto_play_seconds' => $autoPlay,
            'bg_slideshow' => $bgSlideshow,
            'bg_slideshow_seconds' => $bgSec,
            'text_effect' => $textEffect,
            'text_speed' => $textSpeed,
        ];
    }

    /**
     * Definisi default urutan & status aktif 11 section undangan publik.
     *
     * @return list<array{key: string, label: string, enabled: bool}>
     */
    public static function defaultSections(): array
    {
        return [
            ['key' => 'cover', 'label' => 'Cover & Pembuka', 'enabled' => true],
            ['key' => 'quote', 'label' => 'Kutipan, Monogram & Hashtag', 'enabled' => true],
            ['key' => 'groom', 'label' => 'Profil Mempelai Pria', 'enabled' => true],
            ['key' => 'bride', 'label' => 'Profil Mempelai Wanita', 'enabled' => true],
            ['key' => 'countdown', 'label' => 'Hitung Mundur & Simpan Tanggal', 'enabled' => true],
            ['key' => 'events', 'label' => 'Rangkaian Sesi Acara', 'enabled' => true],
            ['key' => 'rsvp', 'label' => 'Konfirmasi Kehadiran (RSVP)', 'enabled' => true],
            ['key' => 'wishes', 'label' => 'Ucapan & Doa Tamu', 'enabled' => true],
            ['key' => 'gallery', 'label' => 'Galeri & Kisah Cinta', 'enabled' => true],
            ['key' => 'gift', 'label' => 'Tanda Kasih (Rekening / QRIS)', 'enabled' => true],
            ['key' => 'closing', 'label' => 'Penutup', 'enabled' => true],
        ];
    }

    /**
     * @return list<array{key: string, label: string, enabled: bool}>
     */
    public function resolvedSections(): array
    {
        $defaults = collect(self::defaultSections())->keyBy('key');
        $saved = is_array($this->sections) ? $this->sections : [];
        $resolved = [];
        $seen = [];

        foreach ($saved as $item) {
            if (! is_array($item) || empty($item['key'])) {
                continue;
            }
            $key = (string) $item['key'];
            if (! $defaults->has($key) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $resolved[] = [
                'key' => $key,
                'label' => $defaults[$key]['label'],
                'enabled' => (bool) ($item['enabled'] ?? true),
            ];
        }

        foreach ($defaults as $key => $defaultItem) {
            if (! isset($seen[$key])) {
                $resolved[] = $defaultItem;
            }
        }

        return $resolved;
    }

    /**
     * Template pesan WhatsApp default untuk tombol "Kirim via WhatsApp" manual oleh admin.
     */
    public static function defaultWhatsappTemplate(): string
    {
        return "Yth. {nama},\n\nTanpa mengurangi rasa hormat, perkenankan kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara *{acara}* pada {tanggal}.\n\nBuka undangan digital & konfirmasi kehadiran di sini:\n{link}\n\nTerima kasih.";
    }

    public function whatsappTemplate(): string
    {
        $content = is_array($this->content) ? $this->content : [];
        $custom = trim((string) ($content['whatsapp_template'] ?? ''));

        return $custom !== '' ? $custom : self::defaultWhatsappTemplate();
    }

    /**
     * Template pesan pengingat WhatsApp default untuk tamu yang belum menjawab RSVP.
     */
    public static function defaultReminderTemplate(): string
    {
        return "Halo {nama},\n\nKami mengingatkan kembali undangan acara *{acara}* pada {tanggal}. Mohon konfirmasi kehadiran Anda melalui link berikut:\n{link}\n\nTerima kasih.";
    }

    public function reminderTemplate(): string
    {
        $content = is_array($this->content) ? $this->content : [];
        $custom = trim((string) ($content['reminder_template'] ?? ''));

        return $custom !== '' ? $custom : self::defaultReminderTemplate();
    }

    /**
     * Konten terstruktur undangan dengan nilai fallback aman.
     *
     * @return array<string, mixed>
     */
    public function resolvedContent(): array
    {
        $content = is_array($this->content) ? $this->content : [];
        $coupleTitle = $this->couple_title
            ?: trim(($this->groom_name ?? '').' & '.($this->bride_name ?? ''), ' &')
            ?: $this->name;

        $sessions = $content['sessions'] ?? null;
        if (! is_array($sessions) || count($sessions) === 0) {
            $sessions = [];
            if ($this->ceremony_date !== null) {
                $sessions[] = [
                    'title' => 'Akad Nikah',
                    'date' => $this->ceremony_date->format('Y-m-d'),
                    'start_time' => $this->ceremony_date->format('H:i'),
                    'end_time' => $this->ceremony_date->copy()->addHours(2)->format('H:i'),
                    'venue' => $this->venue ?? '',
                    'address' => $this->venue_address ?? '',
                    'maps_url' => $this->maps_url ?? '',
                ];
            }
            $recDate = $this->reception_date ?? $this->event_date;
            if ($recDate !== null) {
                $sessions[] = [
                    'title' => 'Resepsi Pernikahan',
                    'date' => $recDate->format('Y-m-d'),
                    'start_time' => $recDate->format('H:i'),
                    'end_time' => $recDate->copy()->addHours(3)->format('H:i'),
                    'venue' => $this->venue ?? '',
                    'address' => $this->venue_address ?? '',
                    'maps_url' => $this->maps_url ?? '',
                ];
            }
        }

        return [
            'couple_title' => $coupleTitle,
            'monogram' => $content['monogram'] ?? self::buildMonogram($this->groom_name, $this->bride_name),
            'hashtag' => $content['hashtag'] ?? '',
            'quote' => $content['quote'] ?? ($content['opening_quote'] ?? ''),
            'quote_source' => $content['quote_source'] ?? '',
            'groom_full_name' => $content['groom_full_name'] ?? ($this->groom_name ?? ''),
            'groom_parents' => $content['groom_parents'] ?? '',
            'groom_instagram' => preg_replace('/[^a-zA-Z0-9._]/', '', (string) ($content['groom_instagram'] ?? '')) ?? '',
            'bride_full_name' => $content['bride_full_name'] ?? ($this->bride_name ?? ''),
            'bride_parents' => $content['bride_parents'] ?? '',
            'bride_instagram' => preg_replace('/[^a-zA-Z0-9._]/', '', (string) ($content['bride_instagram'] ?? '')) ?? '',
            'sessions' => array_values($sessions),
            'stories' => is_array($content['stories'] ?? null) ? array_values($content['stories']) : [],
            'bank_accounts' => is_array($content['bank_accounts'] ?? null) ? array_values($content['bank_accounts']) : [],
            'closing_text' => $content['closing_text'] ?? 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.',
            'whatsapp_template' => $this->whatsappTemplate(),
        ];
    }

    public static function buildMonogram(?string $groom, ?string $bride): string
    {
        $g = mb_strtoupper(mb_substr(trim((string) $groom), 0, 1));
        $b = mb_strtoupper(mb_substr(trim((string) $bride), 0, 1));

        if ($g !== '' && $b !== '') {
            return "{$g} & {$b}";
        }

        return $g !== '' ? $g : ($b !== '' ? $b : 'M');
    }

    public function publicUrl(?string $accessCode = null): string
    {
        $base = url('/i/'.urlencode((string) $this->slug));

        if ($accessCode !== null && $accessCode !== '') {
            return $base.'?code='.urlencode($accessCode);
        }

        return $base;
    }

    public function isAnimatedInvitation(): bool
    {
        return ($this->invitation_mode ?? InvitationMode::Standard) === InvitationMode::Animated;
    }

    public function invitationModeValue(): string
    {
        return ($this->invitation_mode ?? InvitationMode::Standard)->value;
    }

    public function resolvedAnimationTemplate(): AnimationTemplate
    {
        return $this->animation_template ?? AnimationTemplate::VintageGarden;
    }

    public function animationTemplateValue(): string
    {
        return $this->resolvedAnimationTemplate()->value;
    }

    public function isRsvpDeadlinePassed(?CarbonInterface $now = null): bool
    {
        if ($this->rsvp_deadline === null) {
            return false;
        }

        return ($now ?? now())->greaterThan($this->rsvp_deadline);
    }
}
