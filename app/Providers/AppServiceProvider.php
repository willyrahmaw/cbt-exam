<?php

namespace App\Providers;

use App\Models\CbtSetting;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app()->setLocale('id');
        Carbon::setLocale('id');

        try {
            if (Schema::hasTable('cbt_settings')) {
                $timezone = CbtSetting::get('timezone', config('app.timezone', 'Asia/Jakarta'));
                if ($timezone) {
                    date_default_timezone_set($timezone);
                    config(['app.timezone' => $timezone]);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika database belum siap / saat proses migrasi awal
        }

        view()->composer(['layouts.admin', 'layouts.guru', 'layouts.siswa'], function ($view) {
            try {
                $schoolName = Schema::hasTable('cbt_settings')
                    ? CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan')
                    : 'SMA Negeri 1 CBT Unggulan';
                $academicYear = Schema::hasTable('cbt_settings')
                    ? CbtSetting::get('academic_year', '2026/2027')
                    : '2026/2027';
            } catch (\Throwable $e) {
                $schoolName = 'SMA Negeri 1 CBT Unggulan';
                $academicYear = '2026/2027';
            }

            $view->with([
                'cbtSchoolName' => $schoolName,
                'cbtAcademicYear' => $academicYear,
            ]);
        });

        // Otomatis paksa HTTPS jika diakses via reverse proxy / tunnel (seperti ngrok) atau protokol HTTPS
        if (
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (request()->header('x-forwarded-proto') === 'https')
            || str_contains((string) request()->getHost(), 'ngrok')
            || app()->environment('production')
        ) {
            URL::forceScheme('https');
        }

        // Definisi Named Rate Limiters Terpusat
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('exports', function (Request $request) {
            return Limit::perMinute(15)->by($request->user()?->id ?: $request->ip())->response(function () {
                abort(429, 'Terlalu banyak permintaan pembuatan berkas. Silakan coba beberapa saat lagi.');
            });
        });

        RateLimiter::for('token-input', function (Request $request) {
            return Limit::perMinute(6)->by($request->user()?->id ?: $request->ip());
        });
    }
}
