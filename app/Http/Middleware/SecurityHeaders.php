<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Add baseline browser security headers to every web response.
     *
     * A strict Content-Security-Policy is deferred: CoolAdmin and Kalles still
     * rely on inline scripts, and a tight CSP would break those pages.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Stop other sites from putting this app in an iframe (clickjacking).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Stop browsers from guessing a different content type than we send.
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // Send the origin on cross-site requests, not the full URL path.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
