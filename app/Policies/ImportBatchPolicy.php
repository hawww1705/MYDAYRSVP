<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\ImportBatch;
use App\Models\User;

class ImportBatchPolicy
{
    public function viewAny(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function create(User $user, Event $event): bool
    {
        return $user->canAccessOrganization($event->organization_id);
    }

    public function view(User $user, ImportBatch $importBatch): bool
    {
        return $user->canAccessOrganization($importBatch->organization_id);
    }

    public function downloadFailedReport(User $user, ImportBatch $importBatch): bool
    {
        return $user->canAccessOrganization($importBatch->organization_id);
    }
}
