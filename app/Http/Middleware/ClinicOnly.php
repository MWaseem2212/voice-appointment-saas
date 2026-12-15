<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Pages of a clinic: needs a clinic user whose account is not suspended or removed. */
class ClinicOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $clinic = $user->clinic;

        if (! $clinic) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'This account is not linked to a clinic. Please contact support.']);
        }

        if ($clinic->trashed() || $clinic->isSuspended()) {
            return redirect()->route('suspended');
        }

        return $next($request);
    }
}
