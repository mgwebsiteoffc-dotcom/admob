<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProductAccess
{
    public function handle(Request $request, Closure $next, string $product): Response
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessProduct($product), 403);

        return $next($request);
    }
}
