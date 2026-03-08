<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckAppKey
{
    /**
     * Every API request must carry the X-App-Key header matching APP_KEY.
     * This prevents random public access to the API surface.
     */
    public function handle(Request $request, Closure $next)
    {
        $appKey = $request->header('X-App-Key');

        if (empty($appKey) || $appKey !== config('app.key')) {
            return response()->json(['message' => 'Invalid or missing app key.'], 401);
        }

        return $next($request);
    }
}
