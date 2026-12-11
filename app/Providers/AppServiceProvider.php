<?php

namespace App\Providers;

use App\Services\Ai\Catalog\Contracts\CatalogIntentInterpreter;
use App\Services\Ai\Catalog\MinimaxCatalogIntentInterpreter;
use App\Services\Ai\Contracts\ChatCompletion;
use App\Services\Ai\MinimaxChatCompletion;
use App\Services\Ai\Rfq\Contracts\RfqLineInterpreter;
use App\Services\Ai\Rfq\Contracts\RfqResponseInterpreter;
use App\Services\Ai\Rfq\MinimaxRfqLineInterpreter;
use App\Services\Ai\Rfq\MinimaxRfqResponseInterpreter;
use App\Services\Ai\Taxonomy\Contracts\TaxonomyInterpreter;
use App\Services\Ai\Taxonomy\MinimaxTaxonomyInterpreter;
use App\Services\Commercial\CommercialParameters;
use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\Payment\WebpayPlusGateway;
use App\Services\WhatsApp\Contracts\WhatsAppGateway;
use App\Services\WhatsApp\OpenWaGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CommercialParameters::class);
        $this->app->scoped(\App\Services\Catalog\ProductComparator::class);
        $this->app->scoped(\App\Services\Rfq\RequirementBasket::class);
        $this->app->bind(PaymentGateway::class, WebpayPlusGateway::class);
        $this->app->bind(ChatCompletion::class, MinimaxChatCompletion::class);
        $this->app->bind(RfqLineInterpreter::class, MinimaxRfqLineInterpreter::class);
        $this->app->bind(RfqResponseInterpreter::class, MinimaxRfqResponseInterpreter::class);
        $this->app->bind(CatalogIntentInterpreter::class, MinimaxCatalogIntentInterpreter::class);
        $this->app->bind(TaxonomyInterpreter::class, MinimaxTaxonomyInterpreter::class);
        $this->app->bind(WhatsAppGateway::class, OpenWaGateway::class);
    }

    public function boot(): void
    {
        RateLimiter::for('campaign-mail', fn (): Limit => Limit::perSecond(
            max(1, (int) config('obrava.mail.rate_per_second', 8)),
        ));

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
