<?php

use App\Models\Event;
use App\Models\Organization;
use App\Models\User;

test('authenticated eo admin can view dashboard, event edit, and import pages', function () {
    $org = Organization::factory()->create(['name' => 'EO Mandiri']);
    $user = User::factory()->forOrganization($org)->create();
    $event = Event::factory()->for($org)->create(['name' => 'Konferensi Tech 2026']);

    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('EO Mandiri')
        ->assertSee('Konferensi Tech 2026');

    $this->get(route('events.edit', $event))
        ->assertOk()
        ->assertSee('Konferensi Tech 2026');

    $this->get(route('events.imports.index', $event))
        ->assertOk()
        ->assertSee('Unduh Template (.xlsx)');
});

test('guests cannot access protected dashboard or event routes', function () {
    $event = Event::factory()->create();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('events.index'))->assertRedirect(route('login'));
    $this->get(route('events.guests.index', $event))->assertRedirect(route('login'));
    $this->get(route('events.imports.index', $event))->assertRedirect(route('login'));
});
