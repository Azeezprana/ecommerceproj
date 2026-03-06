<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BlockBadBots
{
    public function handle(Request $request, Closure $next)
    {
        $userAgent = $request->header('User-Agent');

        // Always allow legitimate bots
        $allowedBots = [
            'Googlebot',
            'Google-InspectionTool',
            'Bingbot',
            'DuckDuckBot',
            'Applebot',
            'AdsBot-Google',
            'Mediapartners-Google',
            'Chrome-Lighthouse',
        ];

        foreach ($allowedBots as $good) {
            if ($userAgent && stripos($userAgent, $good) !== false) {
                return $next($request);
            }
        }

        // Allow sitemap & robots before any block
        if (in_array($request->path(), ['sitemap.xml', 'robots.txt'])) {
            return $next($request);
        }

        // Block bad bots
        $blockedBots = [
            'AhrefsBot',
            'SemrushBot',
            'MJ12bot',
            'DotBot',
            'Baiduspider',
            'YandexBot',
            'Scrapy',
            'python-requests', // you can remove this if sitemap generator uses it
        ];

        foreach ($blockedBots as $bot) {
            if ($userAgent && stripos($userAgent, $bot) !== false) {
                \Log::warning('Blocked bot: ' . $userAgent);
                abort(403, 'Access denied – suspicious bot activity');
            }
        }

        return $next($request);
    }
}
