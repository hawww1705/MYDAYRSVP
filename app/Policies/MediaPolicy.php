<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function viewAny(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function create(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function update(User $user, Media $media): bool
    {
        return $user->canAccessOrganization($media->organization_id);
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->canAccessOrganization($media->organization_id);
    }
}
