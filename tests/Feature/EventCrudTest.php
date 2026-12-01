<?php

use App\Enums\PaxRule;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Theme;
use App\Models\User;

test('eo admin can perform full wedding event crud with theme and css design tokens', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->forOrganization($org)->create();
    $theme = Theme::factory()->create([
        'name' => 'Klasik Elegan',
        'default_tokens' => [
            '--color-bg' => '#FAF7F2',
            '--color-primary' => '#8C6239',
        ],
    ]);

    $this->actingAs($user);

    // Create
    $this->get(route('events.create'))
        ->assertOk()
        ->assertSee('Klasik Elegan');

    $createResponse = $this->post(route('events.store'), [
        'theme_id' => $theme->id,
        'name' => 'Pernikahan Reza & Sari',
        'groom_name' => 'Reza Mahendra',
        'bride_name' => 'Sari Puspita',
        'couple_title' => 'Reza & Sari',
        'slug' => 'pernikahan-reza-sari',
        'event_date' => '2026-12-20 18:00:00',
        'ceremony_date' => '2026-12-20 09:00:00',
        'reception_date' => '2026-12-20 18:00:00',
        'rsvp_deadline' => '2026-12-15 23:59:00',
        'venue' => 'Hotel Mulia',
        'venue_address' => 'Jl. Asia Afrika, Senayan, Jakarta',
        'maps_url' => 'https://maps.google.com/?q=Hotel+Mulia',
        'pax_rule' => PaxRule::MaxAllocation->value,
        'is_published' => true,
        'theme_tokens' => [
            '--color-primary' => '#7A4928',
        ],
    ]);

    $event = Event::where('slug', 'pernikahan-reza-sari')->first();
    expect($event)->not->toBeNull()
        ->and($event->theme_id)->toBe($theme->id)
        ->and($event->couple_title)->toBe('Reza & Sari')
        ->and($event->is_published)->toBeTrue()
        ->and($event->resolvedThemeTokens()['--color-primary'])->toBe('#7A4928')
        ->and($event->resolvedThemeTokens()['--color-bg'])->toBe('#FAF7F2');

    $createResponse->assertRedirect(route('events.guests.index', $event));

    // Read & Search
    $this->get(route('events.index', ['search' => 'Mulia']))
        ->assertOk()
        ->assertSee('Pernikahan Reza & Sari');

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('Hotel Mulia')
        ->assertSee('Klasik Elegan');

    // Update
    $this->patch(route('events.update', $event), [
        'theme_id' => $theme->id,
        'name' => 'Resepsi Reza & Sari',
        'slug' => 'resepsi-reza-sari',
        'event_date' => '2026-12-21 19:00:00',
        'venue' => 'Balai Kartini',
        'pax_rule' => PaxRule::Unlimited->value,
        'is_published' => false,
    ])->assertRedirect(route('events.index'));

    expect($event->fresh()->name)->toBe('Resepsi Reza & Sari')
        ->and($event->fresh()->pax_rule)->toBe(PaxRule::Unlimited)
        ->and($event->fresh()->is_published)->toBeFalse();

    // Delete
    $this->delete(route('events.destroy', $event))
        ->assertRedirect(route('events.index'));

    expect(Event::find($event->id))->toBeNull();
});

test('two different organizations can use the same event slug', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    $userB = User::factory()->forOrganization($orgB)->create();

    Event::factory()->for($orgA)->create(['slug' => 'wedding-2026']);

    $this->actingAs($userB)
        ->post(route('events.store'), [
            'name' => 'Wedding 2026',
            'slug' => 'wedding-2026',
            'event_date' => now()->addDays(14)->format('Y-m-d H:i:s'),
            'pax_rule' => PaxRule::MaxAllocation->value,
        ])
        ->assertRedirect();

    expect(Event::withoutGlobalScopes()->where('slug', 'wedding-2026')->count())->toBe(2);
});
