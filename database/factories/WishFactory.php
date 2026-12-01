<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Wish;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wish>
 */
class WishFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => null,
            'guest_id' => null,
            'sender_name' => fake()->name(),
            'message' => fake()->sentence(12),
            'is_approved' => true,
            'is_visible' => true,
            'is_pinned' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Wish $wish): void {
            if ($wish->guest_id !== null) {
                $guest = Guest::withoutGlobalScopes()->find($wish->guest_id);
                if ($guest !== null) {
                    $wish->event_id = $guest->event_id;
                    $wish->organization_id = $guest->organization_id;

                    return;
                }
            }

            if ($wish->event_id === null) {
                $event = Event::factory()->create();
                $wish->event_id = $event->id;
                $wish->organization_id = $event->organization_id;
            }
        });
    }
}
