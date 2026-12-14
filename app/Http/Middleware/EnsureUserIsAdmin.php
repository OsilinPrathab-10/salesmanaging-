<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Check if user has Admin role
        if (!Auth::user()->hasRole('Admin')) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'email' => 'You do not have permission to access the admin panel. Only Admin users are allowed.',
            ]);
        }

        return $next($request);
    }
}
