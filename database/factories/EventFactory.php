<?php

namespace Database\Factories;

use App\Enums\AnimationTemplate;
use App\Enums\InvitationMode;
use App\Enums\PaxRule;
use App\Models\Event;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $groom = fake()->firstNameMale();
        $bride = fake()->firstNameFemale();
        $name = "Pernikahan {$groom} & {$bride}";
        $eventDate = fake()->dateTimeBetween('+1 week', '+3 months');

        return [
            'organization_id' => Organization::factory(),
            'theme_id' => null,
            'invitation_mode' => InvitationMode::Standard,
            'animation_template' => AnimationTemplate::VintageGarden,
            'animation_settings' => Event::defaultAnimationSettings(),
            'name' => $name,
            'groom_name' => $groom,
            'bride_name' => $bride,
            'couple_title' => "{$groom} & {$bride}",
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'event_date' => $eventDate,
            'ceremony_date' => (clone $eventDate)->setTime(9, 0),
            'reception_date' => (clone $eventDate)->setTime(11, 30),
            'venue' => fake()->company().' Ballroom',
            'venue_address' => fake()->streetAddress().', '.fake()->city(),
            'maps_url' => 'https://maps.google.com/?q=-6.2088,106.8456',
            'rsvp_deadline' => (clone $eventDate)->modify('-3 days'),
            'pax_rule' => PaxRule::MaxAllocation,
            'allow_rsvp_without_code' => false,
            'wish_moderation' => false,
            'is_published' => true,
            'theme_tokens' => null,
            'content' => [
                'quote' => 'Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara pernikahan kami.',
            ],
            'sections' => Event::defaultSections(),
            'google_sheet_id' => null,
            'google_sheet_tab' => null,
            'sheets_enabled' => false,
            'sheets_spreadsheet_id' => null,
            'last_sheet_synced_at' => null,
        ];
    }
}
