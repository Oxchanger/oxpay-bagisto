<?php
/**
 * OxPay Service Provider for Bagisto 2.x.
 *
 * @copyright Copyright (c) 2026 OxWallet / OxLabs (https://oxwallet.app/oxpay)
 * @license   MIT
 */

declare(strict_types=1);

namespace OxLabs\OxPayBagisto\Providers;

use Illuminate\Support\ServiceProvider;
use OxLabs\OxPayBagisto\Services\OxPayClient;

class OxPayServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
    }

    public function register(): void
    {
        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/paymentmethods.php',
            'payment_methods'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/system.php',
            'core'
        );

        $this->app->singleton(OxPayClient::class, function () {
            return new OxPayClient();
        });
    }
}
