<?php

namespace App\Http\Middleware;

use App\CPU\Helpers;
use Closure;

class HappyHoursMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $maintenance_mode = Helpers::happy_hours_prices_update();
        return $next($request);
    }
}
