<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Redirect users with a temporary password to the security settings page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password) {
            if (! $request->routeIs(
                'security.edit',
                'user-password.update',
                'appearance.edit',
                'profile.edit',
                'profile.update',
                'logout',
                'password.confirm',
                'password.confirm.store',
                'password.confirmation',
            )) {
                return redirect()->route('security.edit')
                    ->with('warning', 'Silakan ganti password Anda sebelum melanjutkan.');
            }
        }

        return $next($request);
    }
}
