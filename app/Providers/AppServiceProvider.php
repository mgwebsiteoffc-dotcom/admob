<?php

namespace App\Providers;

use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantManager::class, fn () => new TenantManager());
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Blade::if('product', function (string $product) {
            $user = auth()->user();
            return $user && $user->canAccessProduct($product);
        });

        Blade::if('superadmin', fn () => (bool) auth()->user()?->is_superadmin);
    }
}
