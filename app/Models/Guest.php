<?php

namespace App\Models;

use App\Enums\RsvpStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Guest extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<GuestFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'event_id',
        'import_batch_id',
        'name',
        'phone',
        'access_code',
        'pax_allocated',
        'pax_confirmed',
        'category',
        'is_unregistered',
        'guest_note',
        'rsvp_status',
        'opened_at',
        'first_opened_at',
        'last_opened_at',
        'open_count',
        'responded_at',
        'rsvp_source',
        'link_sent_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Guest $guest): void {
            if (blank($guest->access_code)) {
                $guest->access_code = static::generateUniqueAccessCode((int) $guest->event_id);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pax_allocated' => 'integer',
            'pax_confirmed' => 'integer',
            'is_unregistered' => 'boolean',
            'rsvp_status' => RsvpStatus::class,
            'opened_at' => 'datetime',
            'first_opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
            'open_count' => 'integer',
            'responded_at' => 'datetime',
            'link_sent_at' => 'datetime',
        ];
    }

    public static function generateUniqueAccessCode(int $eventId = 0): string
    {
        do {
            $code = strtoupper(Str::random(12));
        } while (
            static::withoutGlobalScopes()
                ->where('access_code', $code)
                ->exists()
        );

        return $code;
    }

    public function invitationUrl(): string
    {
        $slug = $this->event?->slug ?? (string) $this->event_id;

        return url("/i/{$slug}").'?code='.urlencode((string) $this->access_code);
    }

    public function buildWhatsappMessage(?Event $event = null): string
    {
        $ev = $event ?? $this->event;
        $template = $ev?->whatsappTemplate() ?? Event::defaultWhatsappTemplate();
        $dateText = $ev?->event_date?->translatedFormat('l, d F Y · H:i') ?? '';

        return strtr($template, [
            '{nama}' => (string) $this->name,
            '{link}' => $this->invitationUrl(),
            '{acara}' => (string) ($ev?->couple_title ?: $ev?->name ?: 'Acara Pernikahan'),
            '{tanggal}' => $dateText,
        ]);
    }

    public function whatsappShareUrl(?Event $event = null): string
    {
        $message = $this->buildWhatsappMessage($event);
        $encoded = rawurlencode($message);

        if (filled($this->phone)) {
            return "https://wa.me/{$this->phone}?text={$encoded}";
        }

        return "https://wa.me/?text={$encoded}";
    }

    public function buildReminderMessage(?Event $event = null): string
    {
        $ev = $event ?? $this->event;
        $template = $ev?->reminderTemplate() ?? Event::defaultReminderTemplate();
        $dateText = $ev?->event_date?->translatedFormat('l, d F Y · H:i') ?? '';

        return strtr($template, [
            '{nama}' => (string) $this->name,
            '{link}' => $this->invitationUrl(),
            '{acara}' => (string) ($ev?->couple_title ?: $ev?->name ?: 'Acara Pernikahan'),
            '{tanggal}' => $dateText,
        ]);
    }

    public function whatsappReminderUrl(?Event $event = null): string
    {
        $message = $this->buildReminderMessage($event);
        $encoded = rawurlencode($message);

        if (filled($this->phone)) {
            return "https://wa.me/{$this->phone}?text={$encoded}";
        }

        return "https://wa.me/?text={$encoded}";
    }

    public function linkStatusKey(): string
    {
        if ($this->first_opened_at !== null || $this->opened_at !== null) {
            return 'opened';
        }

        if ($this->link_sent_at !== null) {
            return 'sent';
        }

        return 'unsent';
    }

    public function linkStatusLabel(): string
    {
        return match ($this->linkStatusKey()) {
            'opened' => 'Sudah Dibuka',
            'sent' => 'Terkirim',
            default => 'Belum Dikirim',
        };
    }

    public function linkStatusBadgeClasses(): string
    {
        return match ($this->linkStatusKey()) {
            'opened' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            'sent' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            default => 'bg-slate-100 text-slate-600 ring-slate-300/60',
        };
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<ImportBatch, $this>
     */
    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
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
}
