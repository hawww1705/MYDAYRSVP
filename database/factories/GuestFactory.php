<?php

namespace Database\Factories;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    public function definition(): array
    {
        $allocated = fake()->numberBetween(1, 4);

        return [
            'event_id' => Event::factory(),
            'import_batch_id' => null,
            'name' => fake()->name(),
            'phone' => '628'.fake()->unique()->numerify('12########'),
            'access_code' => strtoupper(Str::random(12)),
            'pax_allocated' => $allocated,
            'pax_confirmed' => null,
            'category' => fake()->randomElement(['VIP', 'Keluarga', 'Rekan Kerja', 'Sahabat', null]),
            'guest_note' => null,
            'rsvp_status' => RsvpStatus::Pending,
            'opened_at' => null,
            'first_opened_at' => null,
            'last_opened_at' => null,
            'open_count' => 0,
            'responded_at' => null,
            'rsvp_source' => null,
            'link_sent_at' => null,
        ];
    }
}
