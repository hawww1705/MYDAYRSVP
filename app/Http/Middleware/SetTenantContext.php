<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Sinkronkan konteks organisasi aktif untuk super_admin dari session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isSuperAdmin()) {
            $activeOrgId = $request->session()->get('active_organization_id');

            if ($activeOrgId !== null && Organization::query()->whereKey((int) $activeOrgId)->exists()) {
                $this->tenantContext->setSuperAdminOrganizationId((int) $activeOrgId);
            } else {
                $this->tenantContext->setSuperAdminOrganizationId(null);
                $request->session()->forget('active_organization_id');
            }
        } else {
            $this->tenantContext->setSuperAdminOrganizationId(null);
        }

        return $next($request);
    }
}
