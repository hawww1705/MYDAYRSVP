<?php

namespace App\Models;

use App\Enums\RsvpLogSource;
use App\Enums\RsvpStatus;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\RsvpLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsvpLog extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<RsvpLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'event_id',
        'guest_id',
        'user_id',
        'source',
        'from_rsvp_status',
        'to_rsvp_status',
        'from_pax_confirmed',
        'to_pax_confirmed',
        'note',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => RsvpLogSource::class,
            'from_rsvp_status' => RsvpStatus::class,
            'to_rsvp_status' => RsvpStatus::class,
            'from_pax_confirmed' => 'integer',
            'to_pax_confirmed' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Guest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
