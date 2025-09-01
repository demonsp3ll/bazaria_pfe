<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }


        $userRoles = [$user->role];
        if ($user->role === 'vendor') {
            $userRoles[] = 'buyer';
        } elseif ($user->role === 'admin') {
            $userRoles[] = 'vendor';
            $userRoles[] = 'buyer';
        }


        $allowed = count(array_intersect($userRoles, $roles)) > 0;
        if (!$allowed) {
            return response()->json(['message' => 'Forbidden'], 403);
        }


        if (in_array('vendor', $roles, true) && !$user->vendor) {
            return response()->json(['message' => 'You are not a vendor.'], 403);
        }

        return $next($request);
    }
}
