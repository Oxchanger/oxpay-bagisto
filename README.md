# OxPay Crypto Payment Gateway for Bagisto 2.x

[![Live Gateway](https://img.shields.io/badge/Live-oxwallet.app%2Foxpay-7c3aed)](https://oxwallet.app/oxpay)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

Accept **USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL, BTC & more** in **Bagisto 2.x** with **0.5% flat fee**, **zero KYC**, and **optional Non-Custodial Direct Wallet settlement** via **OxPay / OxWallet**.

## Features

- **Laravel Auto-Discovery:** Zero manual service provider edits required.
- **Full Bagisto Admin Panel Integration:** Configure API Base URL, API Key (`X-OxPay-Key`), Webhook Secret, and Custody Mode directly under **Configure -> Sales -> Payment Methods**.
- **HMAC-SHA256 Verified Webhooks (`/oxpay/webhook`):** CSRF-exempt endpoint validating `X-OxPay-Timestamp` + `X-OxPay-Signature` with constant-time `hash_equals`.
- **Automated Order & Invoice Handling:**
  - `PAID` / `OVERPAID`: Automatically creates a Bagisto invoice idempotently, updates status to `processing`, stores `txHash`, and logs an order comment.
  - `PARTIALLY_PAID`: Keeps order in `pending_payment` and adds a partial payment review comment.
  - `EXPIRED` / `FAILED`: Cancels pending orders automatically.
  - `webhook.test`: Responds with HTTP 200 verification JSON.

## Installation

```bash
composer require oxlabs/oxpay-bagisto
php artisan optimize:clear
```

## Configuration

1. Open **[OxWallet Merchant Hub](https://oxwallet.app/oxpay)** and generate your **API Key (`X-OxPay-Key`)** and **Webhook Secret**.
2. In Bagisto Admin, go to **Configure -> Sales -> Payment Methods -> OxPay Crypto Payment Gateway**.
3. Enable the gateway and enter your **OxPay API Base URL** (`https://oxwallet.app`), **API Key**, **Webhook Secret**, and **Custody Mode**.
4. Set your Webhook URL in OxPay Merchant Hub to `https://yourstore.com/oxpay/webhook` and click **Test Webhook**.

## Links

- **OxPay Merchant Portal:** [https://oxwallet.app/oxpay](https://oxwallet.app/oxpay)
- **Repository:** [https://github.com/Oxchanger/oxpay-bagisto](https://github.com/Oxchanger/oxpay-bagisto)

<!-- oxpay-seo-links-v1 -->
## Merchant Resources & Comparisons

- **Simple Flat Pricing (0% Direct Non-Custodial, 0.5% flat Vault):** [OxPay Merchant Hub](https://oxwallet.app/oxpay?utm_source=github&utm_campaign=plugin_bagisto)
- **Migrating from Custodial Gateways:** [OxPay vs Cryptomus & NOWPayments (No-KYC Comparison)](https://oxwallet.app/cryptomus-alternative?utm_source=github&utm_campaign=plugin_bagisto)
- **No-Code Invoices & Telegram Billing:** [Hosted Crypto Payment Links (`/paylink`)](https://oxwallet.app/crypto-payment-links?utm_source=github&utm_campaign=plugin_bagisto)
- **Instant Multi-Chain Swaps (USDT, BTC, XMR, TON, SOL):** [No-KYC Crypto Swap](https://oxwallet.app/no-kyc-crypto-swap?utm_source=github&utm_campaign=plugin_bagisto)
- **All 25 Official MIT Plugins:** [Oxchanger/oxpay-plugins](https://github.com/Oxchanger/oxpay-plugins)

## License

MIT License — see [LICENSE](LICENSE).
