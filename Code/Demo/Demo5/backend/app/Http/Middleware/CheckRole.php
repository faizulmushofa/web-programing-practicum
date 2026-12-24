<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Otorisasi berbasis role.
     *
     * Pemakaian di route: ->middleware('role:creator') atau 'role:creator,admin'.
     * Parameter ...$roles menampung role yang diizinkan.
     *
     * Middleware ini WAJIB dipasang setelah 'auth:api' (urutan penting), karena
     * ia membaca user dari token lewat auth('api')->user().
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Admin adalah role superuser: selalu lolos pemeriksaan role apa pun.
        if ($user->isAdmin()) {
            return $next($request);
        }

        if (! $user->hasRole(...$roles)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
