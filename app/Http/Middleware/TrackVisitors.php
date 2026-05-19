<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackVisitors
{
    /**
     * Track active visitors on the storefront.
     * Uses cache to store session-based visitor data with a 5-minute TTL.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only track GET requests on non-admin pages
        if (!$request->isMethod('GET') || $request->is('admin/*') || $request->ajax()) {
            return $response;
        }

        $sessionId = $request->session()->getId();

        // Store this visitor's data (auto-expires after 5 minutes)
        $visitorData = [
            'page' => $request->path(),
            'url' => $request->fullUrl(),
            'timestamp' => now()->timestamp,
            'user_agent' => substr($request->userAgent() ?? '', 0, 100),
        ];

        Cache::put("visitor:{$sessionId}", $visitorData, now()->addMinutes(5));

        // Maintain an index of active visitor session IDs
        $activeVisitors = Cache::get('active_visitors', []);
        $activeVisitors[$sessionId] = now()->timestamp;

        // Clean up expired entries (older than 5 minutes)
        $cutoff = now()->subMinutes(5)->timestamp;
        $activeVisitors = array_filter($activeVisitors, fn($ts) => $ts > $cutoff);

        Cache::put('active_visitors', $activeVisitors, now()->addMinutes(10));

        return $response;
    }
}
