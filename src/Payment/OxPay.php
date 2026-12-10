<?php
/**
 * OxPay Payment Method Class for Bagisto 2.x.
 *
 * @copyright Copyright (c) 2026 OxWallet / OxLabs (https://oxwallet.app/oxpay)
 * @license   MIT
 */

declare(strict_types=1);

namespace OxLabs\OxPayBagisto\Payment;

use Webkul\Payment\Payment\Payment;

class OxPay extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'oxpay';

    /**
     * Return redirect route URL after order placement.
     *
     * @return string
     */
    public function getRedirectUrl(): string
    {
        return route('oxpay.redirect');
    }

    /**
     * Check whether OxPay is active and configured with an API key.
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        if (!$this->getConfigData('active')) {
            return false;
        }

        $apiKey = trim((string) $this->getConfigData('api_key'));
        return $apiKey !== '';
    }
}
