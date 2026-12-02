<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // Check if user is authenticated
        if (!$request->user()) {
            return redirect()->route('login')->with('error', 'Please login to continue.');
        }
        
        $user = $request->user();
        // Administrators also staff the counselor workspace, matching the
        // established MAGIREM role policy. Route-level account approval and
        // participant-scoped controller checks remain in force.
        $hasRole = $user->role === $role
            || ($role === 'counselor' && $user->isAdmin());

        if (!$hasRole) {
            // Log unauthorized access attempt
            \Log::warning('Unauthorized access attempt', [
                'user_id' => $request->user()->id,
                'user_role' => $request->user()->role,
                'required_role' => $role,
                'route' => $request->route()?->getName() ?? 'unmatched'
            ]);
            
            abort(403, 'Unauthorized access. You do not have permission to access this page.');
        }

        return $next($request);
    }
}
