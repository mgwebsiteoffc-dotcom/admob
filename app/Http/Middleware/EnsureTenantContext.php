<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Services\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors(['email' => 'Your account has been deactivated.']);
        }

        $organization = $this->tenants->resolveForUser($user);

        if (! $organization) {
            if ($user->is_superadmin) {
                return redirect()->route('superadmin.dashboard');
            }
            auth()->logout();
            return redirect()->route('login')->withErrors(['email' => 'No organization is linked to this account.']);
        }

        if ($organization->isSuspended() && ! $user->is_superadmin) {
            return response()->view('app.suspended', ['organization' => $organization], 403);
        }

        $this->tenants->setCurrent($organization);
        view()->share('currentOrganization', $organization);
        view()->share('currentUser', $user);

        return $next($request);
    }
}
