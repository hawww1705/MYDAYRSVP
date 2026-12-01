<?php

namespace Database\Factories;

use App\Enums\RsvpLogSource;
use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\RsvpLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RsvpLog>
 */
class RsvpLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => null,
            'guest_id' => null,
            'user_id' => null,
            'source' => RsvpLogSource::Web,
            'from_rsvp_status' => RsvpStatus::Pending,
            'to_rsvp_status' => RsvpStatus::Attending,
            'from_pax_confirmed' => null,
            'to_pax_confirmed' => 2,
            'note' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => 'Mozilla/5.0',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (RsvpLog $log): void {
            if ($log->guest_id !== null) {
                $guest = Guest::withoutGlobalScopes()->find($log->guest_id);
                if ($guest !== null) {
                    $log->event_id = $guest->event_id;
                    $log->organization_id = $guest->organization_id;

                    return;
                }
            }

            if ($log->event_id === null) {
                $event = Event::factory()->create();
                $log->event_id = $event->id;
                $log->organization_id = $event->organization_id;
            }

            if ($log->guest_id === null) {
                $guest = Guest::factory()->for(Event::withoutGlobalScopes()->findOrFail($log->event_id))->create();
                $log->guest_id = $guest->id;
            }
        });
    }
}
