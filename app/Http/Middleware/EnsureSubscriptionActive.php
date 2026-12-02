<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $org = app()->bound('currentOrganization') ? app('currentOrganization') : null;

        if ($org && in_array($org->status, ['cancelled'], true)) {
            return redirect()->route('app.billing')->withErrors([
                'subscription' => 'Your subscription is cancelled. Reactivate to continue.',
            ]);
        }

        return $next($request);
    }
}
