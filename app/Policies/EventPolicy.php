<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->organization_id !== null;
    }

    public function view(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->organization_id !== null;
    }

    public function update(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }
}
