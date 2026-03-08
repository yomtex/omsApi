<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckSuspended
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->profile) {
            if ($user->profile->is_blocked) {
                return response()->json([
                    'message' => 'Your account has been permanently blocked.',
                ], 403);
            }

            if ($user->profile->is_suspended) {
                return response()->json([
                    'message' => 'Your account has been suspended. Reason: ' . ($user->profile->suspended_reason ?? 'N/A'),
                ], 403);
            }
        }

        return $next($request);
    }
}
