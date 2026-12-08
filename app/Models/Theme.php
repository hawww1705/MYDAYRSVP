<?php

namespace App\Models;

use Database\Factories\ThemeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Theme extends Model
{
    /** @use HasFactory<ThemeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'description',
        'preview_image',
        'default_tokens',
        'layout_view',
        'is_active',
        'is_preset',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_tokens' => 'array',
            'is_active' => 'boolean',
            'is_preset' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Tema global (organization_id = null) ditambah tema milik organisasi terkait.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAvailableFor(Builder $query, ?int $organizationId): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($organizationId): void {
                $q->whereNull('organization_id');
                if ($organizationId !== null) {
                    $q->orWhere('organization_id', $organizationId);
                }
            });
    }

    /**
     * Daftar Google Fonts yang diizinkan untuk editor tema.
     *
     * @return array<string, array{label: string, stack: string, google: string}>
     */
    public static function availableFonts(): array
    {
        return [
            'Playfair Display' => [
                'label' => 'Playfair Display (Serif Elegan)',
                'stack' => "'Playfair Display', Georgia, serif",
                'google' => 'Playfair+Display:ital,wght@0,400;0,600;0,700;1,400',
            ],
            'Cormorant Garamond' => [
                'label' => 'Cormorant Garamond (Serif Klasik)',
                'stack' => "'Cormorant Garamond', Georgia, serif",
                'google' => 'Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400',
            ],
            'DM Serif Display' => [
                'label' => 'DM Serif Display (Serif Editorial)',
                'stack' => "'DM Serif Display', Georgia, serif",
                'google' => 'DM+Serif+Display:ital@0;1',
            ],
            'Lora' => [
                'label' => 'Lora (Serif Hangat)',
                'stack' => "'Lora', Georgia, serif",
                'google' => 'Lora:ital,wght@0,400;0,600;0,700;1,400',
            ],
            'Pinyon Script' => [
                'label' => 'Pinyon Script (Kaligrafi Romantis)',
                'stack' => "'Pinyon Script', Georgia, cursive",
                'google' => 'Pinyon+Script',
            ],
            'Lily Script One' => [
                'label' => 'Lily Script One (Kuas Retro)',
                'stack' => "'Lily Script One', Georgia, cursive",
                'google' => 'Lily+Script+One',
            ],
            'Plus Jakarta Sans' => [
                'label' => 'Plus Jakarta Sans (Sans Modern)',
                'stack' => "'Plus Jakarta Sans', system-ui, sans-serif",
                'google' => 'Plus+Jakarta+Sans:wght@400;500;600;700',
            ],
            'Inter' => [
                'label' => 'Inter (Sans Bersih)',
                'stack' => "'Inter', system-ui, sans-serif",
                'google' => 'Inter:wght@400;500;600;700',
            ],
            'Poppins' => [
                'label' => 'Poppins (Sans Geometris)',
                'stack' => "'Poppins', system-ui, sans-serif",
                'google' => 'Poppins:wght@400;500;600;700',
            ],
            'Montserrat' => [
                'label' => 'Montserrat (Sans Kontemporer)',
                'stack' => "'Montserrat', system-ui, sans-serif",
                'google' => 'Montserrat:wght@400;500;600;700',
            ],
        ];
    }

    /**
     * Token CSS variables bawaan tema.
     *
     * @return array<string, string>
     */
    public static function baseDesignTokens(): array
    {
        return [
            '--color-primary' => '#8C6239',
            '--color-accent' => '#C9A27E',
            '--color-bg' => '#FAF7F2',
            '--color-surface' => '#FFFFFF',
            '--color-text' => '#2B2118',
            '--color-muted' => '#6E6259',
            '--color-overlay' => 'rgba(43, 33, 24, 0.65)',
            '--font-heading' => "'Playfair Display', Georgia, serif",
            '--font-body' => "'Plus Jakarta Sans', system-ui, sans-serif",
            '--radius' => '1rem',
        ];
    }

    public static function isValidDesignToken(string $key, string $value): bool
    {
        $val = trim($value);
        $lower = strtolower($val);

        if (
            $val === ''
            || str_contains($lower, 'url(')
            || str_contains($lower, 'expression(')
            || str_contains($lower, 'javascript:')
            || str_contains($lower, '@import')
            || preg_match('/[<>\{\};\\\\]/', $val)
        ) {
            return false;
        }

        if (str_starts_with($key, '--color-')) {
            return (bool) (
                preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $val)
                || preg_match('/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.%\s,]+\)$/i', $val)
            );
        }

        if ($key === '--radius') {
            return (bool) preg_match('/^\d+(?:\.\d+)?(?:px|rem|em|%)$/i', $val);
        }

        return true;
    }

    /**
     * Saring & validasi array input token desain dari form sebelum disimpan ke database.
     *
     * @param  array<string, mixed>|null  $tokens
     * @return array<string, string>|null
     */
    public static function filterDesignTokens(?array $tokens): ?array
    {
        if (! is_array($tokens)) {
            return null;
        }

        $allowedKeys = array_keys(static::baseDesignTokens());
        $filtered = [];

        foreach ($tokens as $key => $value) {
            $tokenKey = (string) $key;
            $trimmed = trim((string) $value);
            if (in_array($tokenKey, $allowedKeys, true) && static::isValidDesignToken($tokenKey, $trimmed)) {
                $filtered[$tokenKey] = $trimmed;
            }
        }

        return count($filtered) > 0 ? $filtered : null;
    }
}
