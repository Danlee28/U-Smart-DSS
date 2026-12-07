<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Carbon;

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
        // Verification emails must use the host phones can reach, rather than
        // the request host (which is often "localhost" on the developer PC).
        VerifyEmail::createUrlUsing(function ($notifiable) {
            $configured = parse_url(config('app.url'));
            $requestRoot = parse_url(request()->root());
            $origin = ($configured['scheme'] ?? 'http').'://'.($configured['host'] ?? 'localhost')
                .(isset($configured['port']) ? ':'.$configured['port'] : '');
            $basePath = $configured['path'] ?? ($requestRoot['path'] ?? '');

            URL::forceRootUrl(rtrim($origin.'/'.trim($basePath, '/'), '/'));

            try {
                return URL::temporarySignedRoute(
                    'verification.verify',
                    Carbon::now()->addMinutes(config('auth.verification.expire', 60)),
                    [
                        'id' => $notifiable->getKey(),
                        'hash' => sha1($notifiable->getEmailForVerification()),
                    ]
                );
            } finally {
                URL::forceRootUrl(null);
            }
        });
    }
}
