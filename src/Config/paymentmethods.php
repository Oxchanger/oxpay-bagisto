<?php
/**
 * OxPay Payment Method Registration for Bagisto 2.x.
 *
 * @copyright Copyright (c) 2026 OxWallet / OxLabs (https://oxwallet.app/oxpay)
 * @license   MIT
 */

declare(strict_types=1);

return [
    'oxpay' => [
        'code' => 'oxpay',
        'title' => 'Pay with Crypto (OxPay - USDT, TON, USDC, SOL, BTC)',
        'description' => 'Instant crypto checkout powered by OxPay / OxWallet. Supports USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL, and BTC.',
        'class' => \OxLabs\OxPayBagisto\Payment\OxPay::class,
        'active' => false,
        'sort' => 5,
    ],
];
