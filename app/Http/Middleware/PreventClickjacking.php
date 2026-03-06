<?php

namespace App\Http\Middleware;

use Closure;

class PreventClickjacking
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        
        // Option 1: Prevent all iframe embedding
        $response->headers->set('X-Frame-Options', 'DENY');

        // Option 2: Allow only your own domain
        // $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Optionally: Use Content-Security-Policy
        // $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'");

        return $response;
    }
}
