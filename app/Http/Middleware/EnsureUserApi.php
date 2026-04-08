<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserApi
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (($request->user()?->role ?? null) !== 'user') {
            return response()->json(['message' => 'Forbidden for you'], 403);
        }

        return $next($request);
    }
}
