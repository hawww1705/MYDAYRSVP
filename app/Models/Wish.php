<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\WishFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wish extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<WishFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'event_id',
        'guest_id',
        'sender_name',
        'message',
        'is_approved',
        'is_visible',
        'is_pinned',
    ];

    protected static function booted(): void
    {
        static::saving(function (Wish $wish): void {
            if ($wish->isDirty('is_visible') && ! $wish->isDirty('is_approved')) {
                $wish->is_approved = $wish->is_visible;
            } elseif ($wish->isDirty('is_approved') && ! $wish->isDirty('is_visible')) {
                $wish->is_visible = $wish->is_approved;
            } elseif ($wish->is_visible === null) {
                $wish->is_visible = (bool) ($wish->is_approved ?? true);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'is_visible' => 'boolean',
            'is_pinned' => 'boolean',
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
}
