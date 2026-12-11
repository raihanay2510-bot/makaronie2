<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Tautan reset password mengarah ke halaman frontend, bukan ke API
        ResetPassword::createUrlUsing(function ($user, string $token) {
            $frontend = rtrim(config('makaronie.frontend_url'), '/');

            $url = $frontend . '/reset-password?token=' . $token . '&email=' . urlencode($user->getEmailForPasswordReset());

            // Hanya untuk pengujian lokal: simpan tautan bersih supaya bisa dibaca
            // AuthController, dan catat juga di log supaya mudah disalin
            if (app()->environment('local')) {
                request()->attributes->set('dev_reset_url', $url);
                Log::info('LINK RESET PASSWORD: ' . $url);
            }

            return $url;
        });
    }
}