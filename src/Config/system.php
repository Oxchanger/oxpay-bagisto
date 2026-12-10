<?php
/**
 * OxPay Admin Configuration Schema for Bagisto 2.x.
 *
 * @copyright Copyright (c) 2026 OxWallet / OxLabs (https://oxwallet.app/oxpay)
 * @license   MIT
 */

declare(strict_types=1);

return [
    [
        'key' => 'sales.payment_methods.oxpay',
        'name' => 'OxPay Crypto Payment Gateway',
        'info' => 'Accept USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL, and BTC via OxPay / OxWallet (0.5% flat fee, Non-Custodial or Custodial).',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'title',
                'title' => 'Checkout Title',
                'type' => 'text',
                'validation' => 'required',
                'channel_based' => false,
                'locale_based' => true,
            ],
            [
                'name' => 'description',
                'title' => 'Description',
                'type' => 'textarea',
                'channel_based' => false,
                'locale_based' => true,
            ],
            [
                'name' => 'active',
                'title' => 'Status',
                'type' => 'boolean',
                'validation' => 'required',
                'channel_based' => false,
                'locale_based' => false,
            ],
            [
                'name' => 'api_url',
                'title' => 'OxPay API Base URL',
                'type' => 'text',
                'info' => 'Default: https://oxwallet.app',
                'channel_based' => false,
                'locale_based' => false,
            ],
            [
                'name' => 'api_key',
                'title' => 'OxPay API Key (X-OxPay-Key)',
                'type' => 'password',
                'info' => 'Paste your Live (oxp_live_...) or Sandbox (oxp_test_...) API key from https://oxwallet.app/#oxpay',
                'channel_based' => false,
                'locale_based' => false,
            ],
            [
                'name' => 'webhook_secret',
                'title' => 'Webhook Secret (HMAC-SHA256)',
                'type' => 'password',
                'info' => 'Set your OxPay Webhook URL to https://yourstore.com/oxpay/webhook',
                'channel_based' => false,
                'locale_based' => false,
            ],
            [
                'name' => 'custody_mode',
                'title' => 'Custody Mode',
                'type' => 'select',
                'options' => [
                    [
                        'title' => 'Use Store Default',
                        'value' => '',
                    ],
                    [
                        'title' => 'Non-Custodial (Direct to Merchant Wallet)',
                        'value' => 'non_custodial',
                    ],
                    [
                        'title' => 'Custodial (OxPay Merchant Vault)',
                        'value' => 'custodial',
                    ],
                ],
                'channel_based' => false,
                'locale_based' => false,
            ],
            [
                'name' => 'sort',
                'title' => 'Sort Order',
                'type' => 'select',
                'options' => [
                    ['title' => '1', 'value' => 1],
                    ['title' => '2', 'value' => 2],
                    ['title' => '3', 'value' => 3],
                    ['title' => '4', 'value' => 4],
                    ['title' => '5', 'value' => 5],
                ],
            ],
        ],
    ],
];
