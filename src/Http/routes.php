<?php
/**
 * OxPay Routes for Bagisto 2.x.
 *
 * @copyright Copyright (c) 2026 OxWallet / OxLabs (https://oxwallet.app/oxpay)
 * @license   MIT
 */

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use OxLabs\OxPayBagisto\Http\Controllers\OxPayController;

Route::group(['middleware' => ['web']], function () {
    Route::get('oxpay/redirect', [OxPayController::class, 'redirect'])->name('oxpay.redirect');
    Route::get('oxpay/return', [OxPayController::class, 'success'])->name('oxpay.return');
    Route::get('oxpay/cancel', [OxPayController::class, 'cancel'])->name('oxpay.cancel');
});

Route::post('oxpay/webhook', [OxPayController::class, 'webhook'])
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('oxpay.webhook');
