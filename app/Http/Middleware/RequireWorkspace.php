<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireWorkspace
{
    public function handle(Request $request, Closure $next, string $workspace): Response
    {
        abort_unless($request->user()?->canAccessWorkspace($workspace), 403);

        return $next($request);
    }
}
