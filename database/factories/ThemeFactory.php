<?php

namespace Database\Factories;

use App\Models\Theme;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Theme>
 */
class ThemeFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Tema '.fake()->words(2, true);

        return [
            'organization_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->sentence(),
            'preview_image' => null,
            'default_tokens' => Theme::baseDesignTokens(),
            'layout_view' => 'invitations.themes.classic',
            'is_active' => true,
            'is_preset' => false,
        ];
    }
}
