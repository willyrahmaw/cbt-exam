<?php

namespace App\Providers;

use App\Models\CbtSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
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

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                $event->user->clearActiveSession();
            }
        });

        try {
            $timezone = CbtSetting::get('timezone', config('app.timezone', 'Asia/Jakarta'));
            if ($timezone) {
                date_default_timezone_set($timezone);
                config(['app.timezone' => $timezone]);
            }
        } catch (\Throwable $e) {
            // Abaikan jika database belum siap / saat proses migrasi awal
        }

        view()->composer(['layouts.admin', 'layouts.guru', 'layouts.pengawas', 'layouts.siswa', 'layouts.portal', 'print.*'], function ($view) {
            try {
                $schoolName = CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
                $schoolAddress = CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
                $academicYear = CbtSetting::get('academic_year', '2026/2027');
                $semester = CbtSetting::get('semester', 'Ganjil');
                $headmasterName = CbtSetting::get('headmaster_name', 'Dr. H. Ahmad Dahlan, M.Pd.');
                $schoolLogo = CbtSetting::get('school_logo') ?: null;
            } catch (\Throwable $e) {
                $schoolName = 'SMA Negeri 1 CBT Unggulan';
                $schoolAddress = 'Jl. Pendidikan No. 123, Kota Pelajar';
                $academicYear = '2026/2027';
                $semester = 'Ganjil';
                $headmasterName = 'Dr. H. Ahmad Dahlan, M.Pd.';
                $schoolLogo = null;
            }

            $view->with([
                'cbtSchoolName' => $schoolName,
                'cbtAcademicYear' => $academicYear,
                'cbtSchoolLogo' => $schoolLogo,
                'schoolName' => $schoolName,
                'schoolAddress' => $schoolAddress,
                'academicYear' => $academicYear,
                'semester' => $semester,
                'headmasterName' => $headmasterName,
                'schoolLogo' => $schoolLogo,
            ]);
        });

        // Otomatis paksa HTTPS hanya jika diakses via proxy HTTPS, ngrok, atau APP_URL memang bertipe https://
        // (agar APP_ENV=production di server LAN / VHD VirtualBox via http:// tetap berjalan normal)
        $appUrl = (string) config('app.url', '');
        if (
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (request()->header('x-forwarded-proto') === 'https')
            || str_contains((string) request()->getHost(), 'ngrok')
            || (app()->environment('production') && str_starts_with($appUrl, 'https://'))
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
