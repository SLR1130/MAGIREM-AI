<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PreventSensitiveCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $wasAuthenticated = Auth::check();
        $response = $next($request);
        if ($wasAuthenticated || Auth::check() || $request->is('login', 'logout', 'api/ai/*')) {
            if (!$response->headers->hasCacheControlDirective('private') || !$response->headers->hasCacheControlDirective('no-store')) {
                $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            }
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }
        return $response;
    }
}
