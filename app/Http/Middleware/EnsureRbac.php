<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRbac
{
    /**
     * Handle incoming request with Role & Permission RBAC checks.
     *
     * Format penggunaan:
     * - rbac:admin
     * - rbac:admin,guru
     * - rbac:role:admin,guru
     * - rbac:permission:users.manage
     * - rbac:permission:exams.manage,questions.manage
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        /** @var User $user */
        $user = Auth::user();

        // Validasi Akun Aktif
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.');
        }

        if (empty($guards)) {
            return $next($request);
        }

        $isAuthorized = false;

        foreach ($guards as $guard) {
            $parts = explode(':', $guard, 2);

            if (count($parts) === 2 && $parts[0] === 'permission') {
                // Pengecekan berbasis izin (Permission)
                $permissions = explode(',', $parts[1]);
                if ($user->hasPermission($permissions)) {
                    $isAuthorized = true;
                    break;
                }
            } elseif (count($parts) === 2 && $parts[0] === 'role') {
                // Pengecekan eksplisit berbasis role
                $roles = explode(',', $parts[1]);
                if ($user->hasRole($roles)) {
                    $isAuthorized = true;
                    break;
                }
            } else {
                // Shorthand role (misal: 'admin', 'admin,guru')
                $roles = explode(',', $guard);
                if ($user->hasRole($roles)) {
                    $isAuthorized = true;
                    break;
                }
            }
        }

        if (! $isAuthorized) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses area ini.');
        }

        return $next($request);
    }
}
