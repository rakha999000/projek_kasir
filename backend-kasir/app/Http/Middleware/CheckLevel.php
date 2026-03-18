<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckLevel
{
    public function handle(Request $request, Closure $next, ...$levels)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        if (!in_array($user->level, $levels)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Level user tidak memenuhi.'
            ], 403);
        }

        return $next($request);
    }
}