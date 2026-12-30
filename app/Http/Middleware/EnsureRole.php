<?php

namespace App\Http\Middleware;

use App\Models\CbtSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'));
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.');
        }

        if (empty($roles)) {
            return $next($request);
        }

        // Mendukung format 'admin,guru' atau argumen terpisah ('admin', 'guru')
        $allowedRoles = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $r) {
                $allowedRoles[] = trim($r);
            }
        }

        $userRoleKeys = $user->effectiveRoleKeys();
        $isSiswaOnlyRoute = count($allowedRoles) === 1 && $allowedRoles[0] === 'siswa';
        $hasAccess = ($user->role === 'admin' && ! $isSiswaOnlyRoute)
            ? true
            : array_intersect($userRoleKeys, $allowedRoles) !== [];

        if (! $hasAccess) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses area ini.');
        }

        if (
            $request->isMethod('GET')
            && session('is_using_default_password', false)
            && ! $request->routeIs('profile', '*.profile', 'logout')
            && ! $request->is('livewire/*', 'api/*')
            && (bool) CbtSetting::get('force_change_default_password', false)
        ) {
            return redirect()->route('profile', ['tab' => 'password'])
                ->with('warning', 'Demi keamanan, silakan ganti kata sandi default Anda terlebih dahulu sebelum melanjutkan.');
        }

        if ($user->role === 'siswa' && $user->active_session_id === $request->session()->getId()) {
            if ($user->last_seen_at === null || $user->last_seen_at->lt(now()->subMinute())) {
                $user->forceFill(['last_seen_at' => now()])->saveQuietly();
            }
        }

        return $next($request);
    }
}
