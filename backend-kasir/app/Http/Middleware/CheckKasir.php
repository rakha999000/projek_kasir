<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckKasir
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->level !== 'kasir') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Hanya kasir.'
            ], 403);
        }

        return $next($request);
    }
}