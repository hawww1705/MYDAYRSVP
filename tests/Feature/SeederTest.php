<?php

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Media;
use App\Models\Organization;
use App\Models\RsvpLog;
use App\Models\Theme;
use App\Models\User;
use App\Models\Wish;
use Database\Seeders\DatabaseSeeder;

test('demo seeder populates 5 preset themes, 1 EO, 1 full wedding event, 20 guests, media, wishes, and rsvp logs', function () {
    $this->seed(DatabaseSeeder::class);

    $guests = Guest::withoutGlobalScopes()->get();
    $event = Event::withoutGlobalScopes()->where('slug', 'pernikahan-raka-nadia')->firstOrFail();
    $content = $event->resolvedContent();

    expect(Theme::where('is_preset', true)->count())->toBe(5)
        ->and(Organization::count())->toBe(1)
        ->and(Organization::first()?->name)->toBe('MyDay Wedding Organizer')
        ->and($event->resolvedSections())->toHaveCount(11)
        ->and($content['sessions'])->toHaveCount(2)
        ->and($content['stories'])->toHaveCount(3)
        ->and($content['bank_accounts'])->toHaveCount(2)
        ->and($guests)->toHaveCount(20)
        ->and($guests->pluck('access_code')->filter()->unique()->count())->toBe(20)
        ->and($guests->every(fn ($g) => strlen((string) $g->access_code) === 12))->toBeTrue()
        ->and(Media::withoutGlobalScopes()->count())->toBe(7)
        ->and(Wish::withoutGlobalScopes()->count())->toBe(7)
        ->and(RsvpLog::withoutGlobalScopes()->count())->toBe(10)
        ->and(User::where('role', UserRole::SuperAdmin)->count())->toBe(1)
        ->and(User::where('role', UserRole::EoAdmin)->count())->toBe(1);

    $this->post('/login', [
        'email' => 'admin@myday.test',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});
