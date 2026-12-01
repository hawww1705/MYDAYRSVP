<?php

namespace App\Models\Concerns;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Organization;
use App\Models\Scopes\OrganizationScope;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('organization_id') !== null) {
                return;
            }

            $organizationId = static::inferOrganizationIdFromParent($model)
                ?? app(TenantContext::class)->resolveOrganizationId();

            if ($organizationId !== null && $organizationId > 0) {
                $model->setAttribute('organization_id', $organizationId);
            }
        });
    }

    /**
     * Turunkan organization_id dari relasi induk (event / guest) saat create agar tetap konsisten.
     */
    protected static function inferOrganizationIdFromParent(Model $model): ?int
    {
        $eventId = $model->getAttribute('event_id');
        if ($eventId !== null) {
            return Event::withoutGlobalScopes()
                ->whereKey($eventId)
                ->value('organization_id');
        }

        $guestId = $model->getAttribute('guest_id');
        if ($guestId !== null) {
            return Guest::withoutGlobalScopes()
                ->whereKey($guestId)
                ->value('organization_id');
        }

        return null;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->withoutGlobalScope(OrganizationScope::class)
            ->where($this->qualifyColumn('organization_id'), $organizationId);
    }
}
