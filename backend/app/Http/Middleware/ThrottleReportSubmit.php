<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Cache;

class ThrottleReportSubmit
{
    /** Max submissions per window per IP */
    private const MAX_ATTEMPTS = 10;
    private const WINDOW_SECONDS = 60;

    public function handle($request, Closure $next)
    {
        $key = 'report_submit:' . $request->ip();

        $attempts = (int) Cache::get($key, 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            return response()->json([
                'message' => 'Too many submissions. Please try again later.',
            ], 429);
        }

        Cache::put($key, $attempts + 1, self::WINDOW_SECONDS);

        return $next($request);
    }
}
