<?php
/**
 * OxPay Checkout Redirect, Return, Cancel & HMAC-SHA256 Webhook Controller for Bagisto 2.x.
 *
 * @copyright Copyright (c) 2026 OxWallet / OxLabs (https://oxwallet.app/oxpay)
 * @license   MIT
 */

declare(strict_types=1);

namespace OxLabs\OxPayBagisto\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use OxLabs\OxPayBagisto\Services\OxPayClient;
use Webkul\Checkout\Facades\Cart;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;

class OxPayController extends Controller
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected OxPayClient $oxPayClient
    ) {
    }

    /**
     * Create a Bagisto order + OxPay invoice and redirect customer to OxPay hosted checkout.
     */
    public function redirect(): RedirectResponse
    {
        $cart = Cart::getCart();
        if (!$cart) {
            session()->flash('error', 'Your cart session has expired.');
            return redirect()->route('shop.checkout.cart.index');
        }

        try {
            $orderData = (new OrderResource($cart))->jsonSerialize();
            $order = $this->orderRepository->create($orderData);

            $orderId = (string) $order->id;
            $incrementId = (string) ($order->increment_id ?? $order->id);
            $currency = strtoupper((string) ($order->order_currency_code ?? 'USD'));
            $amount = number_format((float) $order->grand_total, 2, '.', '');
            $customerName = trim((string) $order->customer_first_name . ' ' . (string) $order->customer_last_name);
            $storeName = (string) (core()->getCurrentChannel()->name ?? config('app.name', 'Bagisto Store'));

            $payload = [
                'amount' => $amount,
                'currency' => $currency,
                'orderId' => $orderId,
                'title' => sprintf('%s Order #%s', $storeName, $incrementId),
                'custodyMode' => $this->oxPayClient->getCustodyMode(),
                'returnUrl' => route('oxpay.return', ['order_id' => $orderId]),
                'cancelUrl' => route('oxpay.cancel', ['order_id' => $orderId]),
                'webhookUrl' => route('oxpay.webhook'),
                'customer' => [
                    'email' => (string) ($order->customer_email ?? ''),
                    'name' => $customerName,
                ],
                'metadata' => [
                    'platform' => 'bagisto',
                    'pluginVersion' => OxPayClient::PLUGIN_VERSION,
                    'incrementId' => $incrementId,
                ],
            ];

            $invoice = $this->oxPayClient->createInvoice($payload);
            $invoiceCode = (string) ($invoice['invoiceCode'] ?? '');
            $checkoutUrl = (string) ($invoice['checkoutUrl'] ?? '');

            if ($order->payment) {
                $additional = is_array($order->payment->additional) ? $order->payment->additional : [];
                $order->payment->additional = array_merge($additional, [
                    'oxpay_invoice_code' => $invoiceCode,
                    'oxpay_checkout_url' => $checkoutUrl,
                    'oxpay_status' => (string) ($invoice['status'] ?? 'PENDING'),
                ]);
                $order->payment->save();
            }

            Cart::deActivateCart();
            session()->put('oxpay_last_order_id', $order->id);

            return redirect()->away($checkoutUrl);
        } catch (\Throwable $e) {
            Log::error('OxPay Bagisto redirect error', ['error' => $e->getMessage()]);
            session()->flash('error', 'OxPay payment initialization failed: ' . $e->getMessage());
            return redirect()->route('shop.checkout.cart.index');
        }
    }

    /**
     * Handle HMAC-SHA256 verified OxPay webhook notifications.
     */
    public function webhook(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $headerEvent = trim((string) $request->header('X-OxPay-Event', ''));
        $timestamp = trim((string) $request->header('X-OxPay-Timestamp', ''));
        $signature = trim((string) $request->header('X-OxPay-Signature', ''));

        if (!$this->oxPayClient->verifyWebhookSignature($rawBody, $timestamp, $signature)) {
            return response()->json(['ok' => false, 'error' => 'Invalid HMAC signature'], 401);
        }

        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            return response()->json(['ok' => false, 'error' => 'Invalid JSON payload'], 400);
        }

        $event = (string) ($data['event'] ?? $headerEvent);
        if ($event === 'webhook.test') {
            return response()->json([
                'ok' => true,
                'message' => 'OxPay Bagisto webhook verified',
            ], 200);
        }

        $invoiceData = isset($data['invoice']) && is_array($data['invoice']) ? $data['invoice'] : [];
        $orderId = (string) ($invoiceData['externalOrderId'] ?? $invoiceData['orderId'] ?? '');
        if ($orderId === '') {
            return response()->json(['ok' => false, 'error' => 'Missing orderId in webhook payload'], 400);
        }

        $order = $this->orderRepository->find($orderId)
            ?? $this->orderRepository->findOneByField('increment_id', $orderId);
        if (!$order) {
            return response()->json(['ok' => false, 'error' => 'Order not found'], 404);
        }

        $status = strtoupper((string) ($invoiceData['status'] ?? ''));
        $invoiceCode = (string) ($invoiceData['invoiceCode'] ?? '');
        $txHash = (string) ($invoiceData['txHash'] ?? '');
        $receivedCrypto = (string) ($invoiceData['receivedCrypto'] ?? '');
        $symbol = (string) ($invoiceData['symbol'] ?? '');

        if ($order->payment) {
            $additional = is_array($order->payment->additional) ? $order->payment->additional : [];
            $order->payment->additional = array_merge($additional, [
                'oxpay_invoice_code' => $invoiceCode,
                'oxpay_tx_hash' => $txHash,
                'oxpay_status' => $status,
                'oxpay_received_crypto' => trim($receivedCrypto . ' ' . $symbol),
            ]);
            $order->payment->save();
        }

        if ($status === 'PAID' || $status === 'OVERPAID') {
            if (!in_array($order->status, ['processing', 'completed'], true)) {
                if ($order->canInvoice()) {
                    $this->invoiceRepository->create($this->prepareInvoiceData($order));
                }
                $this->orderRepository->update(['status' => 'processing'], $order->id);
                $this->orderCommentRepository->create([
                    'order_id' => $order->id,
                    'comment' => sprintf(
                        'OxPay confirmed crypto payment (%s). Received: %s %s. Invoice: %s. TxHash: %s',
                        $status,
                        $receivedCrypto !== '' ? $receivedCrypto : 'full',
                        $symbol,
                        $invoiceCode,
                        $txHash !== '' ? $txHash : 'N/A'
                    ),
                    'customer_notified' => false,
                ]);
            }
        } elseif ($status === 'PARTIALLY_PAID') {
            if (!in_array($order->status, ['processing', 'completed'], true)) {
                $this->orderRepository->update(['status' => 'pending_payment'], $order->id);
                $this->orderCommentRepository->create([
                    'order_id' => $order->id,
                    'comment' => sprintf(
                        'OxPay partial payment received (%s %s). Invoice: %s. TxHash: %s. Order held for review.',
                        $receivedCrypto,
                        $symbol,
                        $invoiceCode,
                        $txHash !== '' ? $txHash : 'N/A'
                    ),
                    'customer_notified' => false,
                ]);
            }
        } elseif ($status === 'EXPIRED' || $status === 'FAILED') {
            if (in_array($order->status, ['pending', 'pending_payment'], true) && $order->canCancel()) {
                $this->orderCommentRepository->create([
                    'order_id' => $order->id,
                    'comment' => sprintf('OxPay invoice %s ended with status %s. Cancelling pending order.', $invoiceCode, $status),
                    'customer_notified' => false,
                ]);
                $this->orderRepository->cancel($order->id);
            }
        }

        return response()->json([
            'ok' => true,
            'orderId' => (string) $order->id,
            'status' => $status,
        ], 200);
    }

    /**
     * Handle customer return from OxPay hosted checkout.
     */
    public function success(Request $request): RedirectResponse
    {
        $orderId = $request->query('order_id', session()->get('oxpay_last_order_id'));
        $order = $orderId ? $this->orderRepository->find($orderId) : null;

        if (!$order) {
            session()->flash('warning', 'Order could not be located.');
            return redirect()->route('shop.checkout.cart.index');
        }

        $additional = ($order->payment && is_array($order->payment->additional)) ? $order->payment->additional : [];
        $invoiceCode = (string) ($additional['oxpay_invoice_code'] ?? '');
        if ($invoiceCode !== '') {
            try {
                $invoice = $this->oxPayClient->getInvoice($invoiceCode);
                $status = strtoupper((string) ($invoice['status'] ?? ''));
                if ($status === 'EXPIRED' || $status === 'FAILED') {
                    session()->flash('error', 'Your OxPay crypto invoice expired or failed.');
                    return redirect()->route('shop.checkout.cart.index');
                }
            } catch (\Throwable $e) {
                Log::warning('OxPay Bagisto return verification skipped', ['error' => $e->getMessage()]);
            }
        }

        session()->flash('order_id', $order->id);
        return redirect()->route('shop.checkout.onepage.success');
    }

    /**
     * Handle customer cancel return from OxPay hosted checkout.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $orderId = $request->query('order_id', session()->get('oxpay_last_order_id'));
        $order = $orderId ? $this->orderRepository->find($orderId) : null;

        if ($order && in_array($order->status, ['pending', 'pending_payment'], true) && $order->canCancel()) {
            $this->orderRepository->cancel($order->id);
        }

        session()->flash('error', 'Your OxPay crypto payment was cancelled.');
        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Prepare invoice item quantities for Bagisto InvoiceRepository.
     *
     * @param mixed $order
     * @return array<string, mixed>
     */
    private function prepareInvoiceData($order): array
    {
        $invoiceData = ['order_id' => $order->id];
        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }
        return $invoiceData;
    }
}
