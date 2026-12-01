<?php

namespace Database\Factories;

use App\Enums\MediaCollection;
use App\Models\Event;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'type' => 'image',
            'collection' => MediaCollection::Gallery,
            'section_key' => null,
            'file_path' => 'events/gallery/'.fake()->uuid().'.webp',
            'responsive_paths' => null,
            'disk' => 'public',
            'mime_type' => 'image/webp',
            'file_size' => fake()->numberBetween(50_000, 1_500_000),
            'title' => fake()->optional()->words(3, true),
            'caption' => fake()->optional()->sentence(4),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
