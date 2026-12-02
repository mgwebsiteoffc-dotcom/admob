<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot(): void
    {
        Gate::before(function (User $user) {
            return $user->is_superadmin ? true : null;
        });

        Gate::define('manage-tenant', fn (User $user) => in_array($user->role, ['owner', 'admin'], true));
        Gate::define('manage-billing', fn (User $user) => in_array($user->role, ['owner', 'admin'], true));
        Gate::define('write-ads', fn (User $user) => in_array($user->role, ['owner', 'admin', 'ads_manager'], true));
        Gate::define('approve-finance', fn (User $user) => in_array($user->role, ['owner', 'admin', 'finance_approver'], true));
        Gate::define('work-recon', fn (User $user) => in_array($user->role, ['owner', 'admin', 'finance_approver', 'recon_ops'], true));
        Gate::define('manage-team', fn (User $user) => in_array($user->role, ['owner', 'admin'], true));
    }
}
