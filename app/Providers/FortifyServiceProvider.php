<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn (Request $request) => Inertia::render('Auth/Login', [
            'status' => $request->session()->get('status'),
            'canResetPassword' => true,
            'demoAccounts' => (app()->isLocal() || config('app.show_demo_accounts')) ? [
                ['role' => 'Administrator Sistem', 'scope' => 'Akses Penuh', 'email' => 'admin@desaone.test', 'password' => 'password'],
                ['role' => 'Kepala Desa', 'scope' => 'Pimpinan', 'email' => 'kades@ciwuni.test', 'password' => 'password'],
                ['role' => 'Sekretaris Desa', 'scope' => 'Administrasi', 'email' => 'sekdes@ciwuni.test', 'password' => 'password'],
                ['role' => 'Kasi / Kaur', 'scope' => 'Bidang', 'email' => 'kasi@ciwuni.test', 'password' => 'password'],
                ['role' => 'Kepala Dusun', 'scope' => 'Wilayah', 'email' => 'kadus@ciwuni.test', 'password' => 'password'],
                ['role' => 'Operator Desa', 'scope' => 'Pelayanan', 'email' => 'operator@ciwuni.test', 'password' => 'password'],
                ['role' => 'Admin Konten', 'scope' => 'Publikasi', 'email' => 'konten@ciwuni.test', 'password' => 'password'],
                ['role' => 'Admin BUMDes', 'scope' => 'Ekonomi', 'email' => 'bumdes@ciwuni.test', 'password' => 'password'],
                ['role' => 'Petugas PPID', 'scope' => 'Informasi Publik', 'email' => 'ppid@ciwuni.test', 'password' => 'password'],
            ] : [],
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('Auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('Auth/ResetPassword', [
            'email' => $request->input('email'),
            'token' => $request->route('token'),
        ]));

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }
}
