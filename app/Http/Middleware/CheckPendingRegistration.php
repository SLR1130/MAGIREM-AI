<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPendingRegistration
{
    /**
     * Handle an incoming request.
     *
     * If the user is authenticated but not approved, redirect to the account status page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && !$user->isApproved()) {
                return redirect()->route('account.status');
            }
        }
        return $next($request);
    }
}
