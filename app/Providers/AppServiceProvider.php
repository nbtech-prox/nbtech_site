<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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
        RateLimiter::for('public-submissions', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        Mail::extend('brevo', function (array $config) {
            $key = (string) ($config['key'] ?? '');

            if ($key === '') {
                throw new InvalidArgumentException('BREVO_API_KEY não está definida.');
            }

            return (new BrevoTransportFactory)->create(new Dsn('brevo+api', 'default', $key));
        });
    }
}
