<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Batasi akses berdasarkan peran, misalnya `role:ADMIN,SUPERVISOR`.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $allowedRoles = array_map(fn (string $role) => Role::from(strtoupper($role)), $roles);

        if (! $user->hasRole(...$allowedRoles)) {
            abort(403, 'Akses ditolak. Peran Anda tidak memiliki izin untuk aksi ini. Peran yang diizinkan: '.implode(', ', $roles).'.');
        }

        return $next($request);
    }
}
