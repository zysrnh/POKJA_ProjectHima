<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Resolve client IP behind Cloudflare or reverse proxies consistently.
     */
    public static function resolveClientIp(Request $request): string
    {
        $cfIp = trim((string) $request->header('CF-Connecting-IP', ''));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }

        return (string) ($request->ip() ?: '127.0.0.1');
    }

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
        RateLimiter::for('web-global', function (Request $request) {
            $ip = self::resolveClientIp($request);

            if ($request->user()) {
                return Limit::perMinute(1000)->by('web_admin:' . $request->user()->id . '|' . $ip);
            }

            if ($request->hasSession() && $request->session()->has('mahasiswa_id')) {
                return Limit::perMinute(1000)->by('web_mhs:' . $request->session()->get('mahasiswa_id') . '|' . $ip);
            }

            return Limit::perMinute(300)->by('web_guest:' . $ip);
        });

        RateLimiter::for('auth-login', function (Request $request) {
            $ip = self::resolveClientIp($request);
            $account = Str::lower(trim((string) (
                $request->input('identifier')
                ?? $request->input('email')
                ?? $request->input('token')
                ?? ''
            )));

            $limits = [
                Limit::perMinute(120)->by('auth_login_ip:' . $ip),
            ];

            if ($account !== '') {
                $limits[] = Limit::perMinute(20)->by('auth_login_acct:' . $account . '|' . $ip);
            }

            return $limits;
        });

        RateLimiter::for('auth-password-reset', function (Request $request) {
            $ip = self::resolveClientIp($request);
            $target = Str::lower(trim((string) (
                $request->input('reset_identifier')
                ?? $request->route('id')
                ?? ''
            )));

            $limits = [
                Limit::perMinute(60)->by('pw_reset_ip:' . $ip),
            ];

            if ($target !== '') {
                $limits[] = Limit::perMinute(10)->by('pw_reset_target:' . $target . '|' . $ip);
            }

            return $limits;
        });

        RateLimiter::for('polling-sync', function (Request $request) {
            $ip = self::resolveClientIp($request);

            if ($request->user()) {
                return Limit::perMinute(300)->by('poll_admin:' . $request->user()->id . '|' . $ip);
            }

            if ($request->hasSession() && $request->session()->has('mahasiswa_id')) {
                return Limit::perMinute(180)->by('poll_mhs:' . $request->session()->get('mahasiswa_id') . '|' . $ip);
            }

            return Limit::perMinute(120)->by('poll_guest:' . $ip);
        });

        RateLimiter::for('presensi-scan', function (Request $request) {
            $ip = self::resolveClientIp($request);
            $nim = trim((string) $request->input('nim', ''));

            $limits = [
                Limit::perMinute(600)->by('scan_ip:' . $ip),
            ];

            if ($nim !== '') {
                $limits[] = Limit::perMinute(30)->by('scan_nim:' . $nim . '|' . $ip);
            }

            return $limits;
        });

        RateLimiter::for('pendaftaran-submit', function (Request $request) {
            $ip = self::resolveClientIp($request);
            $nim = trim((string) $request->input('nim', ''));

            $limits = [
                Limit::perMinute(60)->by('daftar_ip:' . $ip),
            ];

            if ($nim !== '') {
                $limits[] = Limit::perMinute(10)->by('daftar_nim:' . $nim . '|' . $ip);
            }

            return $limits;
        });
    }
}
