<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use App\Models\Wish;

class WishPolicy
{
    public function viewAny(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function update(User $user, Wish $wish): bool
    {
        return $user->canAccessOrganization($wish->organization_id);
    }

    public function delete(User $user, Wish $wish): bool
    {
        return $user->canAccessOrganization($wish->organization_id);
    }
}
