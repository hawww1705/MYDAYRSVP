<?php

namespace App\Policies;

use App\Models\Theme;
use App\Models\User;

class ThemePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->organization_id !== null;
    }

    public function view(User $user, Theme $theme): bool
    {
        if ($theme->organization_id === null) {
            return true;
        }

        return $user->canAccessOrganization($theme->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->organization_id !== null;
    }

    public function update(User $user, Theme $theme): bool
    {
        if ($theme->organization_id === null) {
            return $user->isSuperAdmin();
        }

        return $user->canAccessOrganization($theme->organization_id);
    }

    public function delete(User $user, Theme $theme): bool
    {
        if ($theme->organization_id === null) {
            return $user->isSuperAdmin();
        }

        return $user->canAccessOrganization($theme->organization_id);
    }
}
