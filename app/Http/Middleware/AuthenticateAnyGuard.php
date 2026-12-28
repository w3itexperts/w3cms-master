<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through when the visitor is logged in on ANY configured
 * guard (web, business, api/sanctum, ...). No permission is checked.
 *
 * Used by routes that are shared between the admin and other portals, such
 * as the custom-field popup and the editor image upload, where a specific
 * guard cannot be required but an anonymous visitor must not get in.
 */
class AuthenticateAnyGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach (array_keys((array) config('auth.guards', [])) as $guard) {
            try {
                if (Auth::guard($guard)->check()) {
                    return $next($request);
                }
            } catch (\Throwable $e) {
                /* a guard whose provider is missing (module removed) simply does not count */
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => false, 'message' => __('Unauthenticated.')], 401);
        }

        return redirect()->guest(url('admin/login'));
    }
}
