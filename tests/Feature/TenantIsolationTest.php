<?php

use App\Enums\PaxRule;
use App\Models\Event;
use App\Models\Guest;
use App\Models\ImportBatch;
use App\Models\Media;
use App\Models\Organization;
use App\Models\RsvpLog;
use App\Models\Theme;
use App\Models\User;
use App\Models\Wish;
use Illuminate\Support\Facades\DB;

test('eo a cannot see or query data belonging to eo b via global scope', function () {
    $orgA = Organization::factory()->create(['name' => 'EO Alpha']);
    $orgB = Organization::factory()->create(['name' => 'EO Beta']);

    $userA = User::factory()->forOrganization($orgA)->create();

    $eventA = Event::factory()->for($orgA)->create(['name' => 'Pernikahan Alpha']);
    $eventB = Event::factory()->for($orgB)->create(['name' => 'Pernikahan Beta']);

    $batchA = ImportBatch::factory()->for($eventA)->create();
    $batchB = ImportBatch::factory()->for($eventB)->create();

    $guestA = Guest::factory()->for($eventA)->create(['name' => 'Tamu Alpha']);
    $guestB = Guest::factory()->for($eventB)->create(['name' => 'Tamu Beta']);

    $mediaA = Media::factory()->for($eventA)->create();
    $mediaB = Media::factory()->for($eventB)->create();

    $wishA = Wish::factory()->for($guestA)->create();
    $wishB = Wish::factory()->for($guestB)->create();

    $logA = RsvpLog::factory()->for($guestA)->create();
    $logB = RsvpLog::factory()->for($guestB)->create();

    $this->actingAs($userA);

    expect(Event::pluck('id')->all())->toBe([$eventA->id])
        ->and(ImportBatch::pluck('id')->all())->toBe([$batchA->id])
        ->and(Guest::pluck('id')->all())->toBe([$guestA->id])
        ->and(Media::pluck('id')->all())->toBe([$mediaA->id])
        ->and(Wish::pluck('id')->all())->toBe([$wishA->id])
        ->and(RsvpLog::pluck('id')->all())->toBe([$logA->id])
        ->and(Event::find($eventB->id))->toBeNull()
        ->and(Guest::find($guestB->id))->toBeNull()
        ->and(ImportBatch::find($batchB->id))->toBeNull()
        ->and(Media::find($mediaB->id))->toBeNull()
        ->and(Wish::find($wishB->id))->toBeNull()
        ->and(RsvpLog::find($logB->id))->toBeNull();
});

test('eo a cannot access eo b routes, attach eo b private theme, or bypass organization via http', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();

    $userA = User::factory()->forOrganization($orgA)->create();
    $privateThemeB = Theme::factory()->for($orgB)->create(['name' => 'Tema Privat B']);
    $eventB = Event::factory()->for($orgB)->create();
    $batchB = ImportBatch::factory()->for($eventB)->create([
        'failed_rows' => 1,
        'errors' => [['row' => 2, 'name' => 'Test', 'raw_phone' => '123', 'pax' => 1, 'category' => '', 'reason' => 'Invalid']],
    ]);
    $guestB = Guest::factory()->for($eventB)->create();

    $this->actingAs($userA);

    $this->get(route('events.show', $eventB))->assertNotFound();
    $this->get(route('events.edit', $eventB))->assertNotFound();
    $this->patch(route('events.update', $eventB), ['name' => 'Hack'])->assertNotFound();
    $this->delete(route('events.destroy', $eventB))->assertNotFound();

    $this->get(route('events.guests.index', $eventB))->assertNotFound();
    $this->get(route('events.guests.show', [$eventB, $guestB]))->assertNotFound();
    $this->patch(route('events.guests.update', [$eventB, $guestB]), ['name' => 'Hack'])->assertNotFound();
    $this->patch(route('events.guests.override-status', [$eventB, $guestB]), ['rsvp_status' => 'attending'])->assertNotFound();

    $this->get(route('events.imports.index', $eventB))->assertNotFound();
    $this->get(route('events.imports.failed-report', [$eventB, $batchB]))->assertNotFound();

    // eo_admin tidak bisa memakai tema privat EO lain
    $this->post(route('events.store'), [
        'name' => 'Event Tema Ilegal',
        'slug' => 'event-tema-ilegal',
        'theme_id' => $privateThemeB->id,
        'event_date' => now()->addDays(10)->format('Y-m-d H:i:s'),
        'pax_rule' => PaxRule::MaxAllocation->value,
    ])->assertSessionHasErrors('theme_id');

    // eo_admin tidak bisa memalsukan organization_id saat membuat event
    $this->post(route('events.store'), [
        'organization_id' => $orgB->id,
        'name' => 'Event Milik A',
        'slug' => 'event-milik-a',
        'event_date' => now()->addDays(10)->format('Y-m-d H:i:s'),
        'pax_rule' => PaxRule::MaxAllocation->value,
    ])->assertRedirect();

    $created = Event::withoutGlobalScopes()->where('slug', 'event-milik-a')->first();
    expect($created)->not->toBeNull()
        ->and($created->organization_id)->toBe($orgA->id);
});

test('eo admin cannot use super admin tenant switcher', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    $userA = User::factory()->forOrganization($orgA)->create();

    $this->actingAs($userA)
        ->post(route('tenant.switch'), ['organization_id' => $orgB->id])
        ->assertForbidden();
});

test('super admin can view all or switch active organization', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    Event::factory()->for($orgA)->create(['name' => 'Event A']);
    Event::factory()->for($orgB)->create(['name' => 'Event B']);

    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee('Event A')
        ->assertSee('Event B');

    $this->actingAs($superAdmin)
        ->post(route('tenant.switch'), ['organization_id' => $orgA->id])
        ->assertRedirect(route('dashboard'));

    $this->actingAs($superAdmin)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee('Event A')
        ->assertDontSee('Event B');
});

test('organization google sheets credentials are encrypted at rest and hidden from array serialization', function () {
    $secretJson = '{"type":"service_account","private_key":"super-secret-key"}';

    $org = Organization::factory()->create([
        'google_sheets_credentials' => $secretJson,
    ]);

    $rawRow = DB::table('organizations')->where('id', $org->id)->first();

    expect($rawRow->google_sheets_credentials)->not->toBe($secretJson)
        ->and($org->fresh()->google_sheets_credentials)->toBe($secretJson)
        ->and($org->toArray())->not->toHaveKey('google_sheets_credentials');
});
