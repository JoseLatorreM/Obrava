<?php

namespace App\Providers;

use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\Payment\WebpayPlusGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, WebpayPlusGateway::class);
    }

    public function boot(): void
    {
        if (PHP_OS_FAMILY === 'Windows' && getenv('OPENSSL_CONF') === false) {
            foreach (['C:\php\extras\ssl\openssl.cnf', 'C:\xampp\php\extras\ssl\openssl.cnf'] as $cnf) {
                if (is_file($cnf)) {
                    putenv("OPENSSL_CONF={$cnf}");
                    break;
                }
            }
        }
    }
}
