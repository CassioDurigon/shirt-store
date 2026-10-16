<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        $r->headers->set('X-Content-Type-Options', 'nosniff');
        $r->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $r->headers->set('Referrer-Policy', 'no-referrer');
        if ($request->routeIs('admin.*') || $request->is('admin*', 'auth/*', 'acompanhar/*', 'checkout*', 'carrinho*')) {
            $r->headers->set('Cache-Control', 'no-store, private');
            $r->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $r;
    }
}
