<?php

namespace App\Tenancy;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    private ?int $forcedOrganizationId = null;

    private ?int $superAdminOrganizationId = null;

    public function setOrganizationId(?int $organizationId): void
    {
        $this->forcedOrganizationId = $organizationId;
    }

    public function setSuperAdminOrganizationId(?int $organizationId): void
    {
        $this->superAdminOrganizationId = $organizationId;
    }

    public function clear(): void
    {
        $this->forcedOrganizationId = null;
        $this->superAdminOrganizationId = null;
    }

    public function resolveOrganizationId(): ?int
    {
        if ($this->forcedOrganizationId !== null) {
            return $this->forcedOrganizationId;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        if ($user->isSuperAdmin()) {
            return $this->superAdminOrganizationId;
        }

        // Fallback -1 mencegah kebocoran data jika akun eo_admin belum terikat ke organization.
        return $user->organization_id ?? -1;
    }

    /**
     * Jalankan callback dalam konteks organisasi tertentu.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(int $organizationId, callable $callback): mixed
    {
        $previous = $this->forcedOrganizationId;
        $this->forcedOrganizationId = $organizationId;

        try {
            return $callback();
        } finally {
            $this->forcedOrganizationId = $previous;
        }
    }
}
