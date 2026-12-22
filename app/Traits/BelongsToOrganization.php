<?php

namespace App\Traits;

use App\Models\Organization;
use App\Models\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Global scope: every query is constrained to the current tenant.
 * Superadmin requests explicitly bypass this via withoutOrganizationScope().
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function ($model) {
            if (! $model->organization_id && app()->bound('currentOrganization')) {
                $model->organization_id = app('currentOrganization')->id;
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeWithoutOrganizationScope($query)
    {
        return $query->withoutGlobalScope(OrganizationScope::class);
    }

    public function scopeForOrganization($query, int $organizationId)
    {
        return $query->withoutGlobalScope(OrganizationScope::class)
            ->where($this->getTable().'.organization_id', $organizationId);
    }
}
