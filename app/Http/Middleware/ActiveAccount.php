<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if ($u && $u->status !== 'active') {
            auth()->logout();
            $request->session()->invalidate();
            abort(403, 'حساب غیرفعال است.');
        }
        if ($u && (! $u->last_seen_at || $u->last_seen_at->lt(now()->subMinutes(10)))) {
            $u->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
