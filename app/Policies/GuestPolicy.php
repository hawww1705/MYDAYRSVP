<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

class GuestPolicy
{
    public function viewAny(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function view(User $user, Guest $guest): bool
    {
        return $user->canAccessOrganization($guest->organization_id);
    }

    public function create(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function update(User $user, Guest $guest): bool
    {
        return $user->canAccessOrganization($guest->organization_id);
    }

    public function overrideStatus(User $user, Guest $guest): bool
    {
        return $user->canAccessOrganization($guest->organization_id);
    }

    public function delete(User $user, Guest $guest): bool
    {
        return $user->canAccessOrganization($guest->organization_id);
    }
}
