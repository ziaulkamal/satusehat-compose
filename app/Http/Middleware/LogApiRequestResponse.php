<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log; // <-- Change this import

class LogApiRequestResponse
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $logEntry = [
            'timestamp' => now()->toISOString(),
            'path' => $request->path(),
            'body' => $request->all(),
            'response' => json_decode($response->getContent(), true) ?? $response->getContent(),
            'client_host' => $request->ip(),
        ];

        // // Lpush and trim to keep only latest 100 logs
        // Redis::lpush('request_logs', json_encode($logEntry));
        // Redis::ltrim('request_logs', 0, 99);
        // Save to standard Laravel log (storage/logs/laravel.log) instead of Redis
        Log::info('API_REQUEST_LOG', $logEntry);
        return $response;
    }
}
