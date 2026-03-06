<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class LogRequestResponseTime
{
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);

        error_log("[" . date('Y-m-d H:i:s') . "] Request received: {$request->method()} {$request->fullUrl()}" . PHP_EOL, 3, storage_path('logs/request_response.log'));

        $response = $next($request);

        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 4);

        error_log("[" . date('Y-m-d H:i:s') . "] Response sent. Duration: {$duration} seconds" . PHP_EOL, 3, storage_path('logs/request_response.log'));

        return $response;
    }
}
