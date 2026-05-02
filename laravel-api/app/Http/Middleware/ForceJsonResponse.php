<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        // Force all API requests to accept JSON
        // This prevents AuthenticationException from redirecting to 'login' route
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
