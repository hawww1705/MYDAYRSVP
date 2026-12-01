<?php

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertOk();
});

test('new eo users can register and get an isolated organization', function () {
    $response = $this->post('/register', [
        'organization_name' => 'Harmoni Wedding EO',
        'name' => 'Test Admin',
        'email' => 'admin@harmoni.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'admin@harmoni.test')->firstOrFail();
    $org = Organization::find($user->organization_id);

    expect($org)->not->toBeNull()
        ->and($org->name)->toBe('Harmoni Wedding EO')
        ->and($org->slug)->toBe('harmoni-wedding-eo')
        ->and($user->role)->toBe(UserRole::EoAdmin);
});
