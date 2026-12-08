<?php

namespace App\Models;

use App\Enums\MediaCollection;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'event_id',
        'type',
        'collection',
        'section_key',
        'file_path',
        'responsive_paths',
        'disk',
        'mime_type',
        'file_size',
        'title',
        'caption',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collection' => MediaCollection::class,
            'responsive_paths' => 'array',
            'file_size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function url(): string
    {
        return $this->resolvePublicOrStorageUrl($this->file_path);
    }

    public function isVideo(): bool
    {
        return $this->type === 'video' || str_starts_with((string) $this->mime_type, 'video/');
    }

    public function isAudio(): bool
    {
        return $this->type === 'audio' || str_starts_with((string) $this->mime_type, 'audio/');
    }

    public function thumbnailUrl(): string
    {
        $paths = is_array($this->responsive_paths) ? $this->responsive_paths : [];
        $thumb = $paths['md'] ?? $paths['sm'] ?? null;

        if (! is_string($thumb) || $thumb === '') {
            return $this->url();
        }

        return $this->resolvePublicOrStorageUrl($thumb);
    }

    private function resolvePublicOrStorageUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'demo/')) {
            return asset($path);
        }

        $disk = $this->disk ?: 'public';

        if ($disk === 'public') {
            return asset('storage/'.ltrim($path, '/'));
        }

        return Storage::disk($disk)->url($path);
    }
}
