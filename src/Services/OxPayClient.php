<?php
/**
 * OxPay REST API & HMAC Webhook Client for Bagisto 2.x.
 *
 * @copyright Copyright (c) 2026 OxWallet / OxLabs (https://oxwallet.app/oxpay)
 * @license   MIT
 */

declare(strict_types=1);

namespace OxLabs\OxPayBagisto\Services;

use Illuminate\Support\Facades\Log;
use RuntimeException;

class OxPayClient
{
    public const PLUGIN_VERSION = '1.0.0';
    public const DEFAULT_API_URL = 'https://oxwallet.app';

    public function getApiUrl(): string
    {
        $url = trim((string) core()->getConfigData('sales.payment_methods.oxpay.api_url'));
        return rtrim($url !== '' ? $url : self::DEFAULT_API_URL, '/');
    }

    public function getApiKey(): string
    {
        return trim((string) core()->getConfigData('sales.payment_methods.oxpay.api_key'));
    }

    public function getWebhookSecret(): string
    {
        return trim((string) core()->getConfigData('sales.payment_methods.oxpay.webhook_secret'));
    }

    public function getCustodyMode(): string
    {
        $mode = trim((string) core()->getConfigData('sales.payment_methods.oxpay.custody_mode'));
        return in_array($mode, ['', 'non_custodial', 'custodial'], true) ? $mode : '';
    }

    /**
     * Create an OxPay invoice via POST {api_url}/v1/pay/invoices.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createInvoice(array $payload): array
    {
        $apiKey = $this->getApiKey();
        if ($apiKey === '') {
            throw new RuntimeException('OxPay API Key is not configured.');
        }

        if (!isset($payload['metadata']) || !is_array($payload['metadata'])) {
            $payload['metadata'] = [];
        }
        $payload['metadata']['platform'] = 'bagisto';
        $payload['metadata']['pluginVersion'] = self::PLUGIN_VERSION;

        $endpoint = $this->getApiUrl() . '/v1/pay/invoices';
        $response = $this->request('POST', $endpoint, $apiKey, $payload);

        if (empty($response['ok']) || empty($response['invoice']['checkoutUrl'])) {
            $error = isset($response['error']) ? (string) $response['error'] : 'Failed to create OxPay invoice.';
            throw new RuntimeException($error);
        }

        return (array) $response['invoice'];
    }

    /**
     * Retrieve an OxPay invoice via GET {api_url}/v1/pay/invoices/{invoiceCode}.
     *
     * @param string $invoiceCode
     * @return array<string, mixed>
     */
    public function getInvoice(string $invoiceCode): array
    {
        $apiKey = $this->getApiKey();
        if ($apiKey === '') {
            throw new RuntimeException('OxPay API Key is not configured.');
        }

        $endpoint = $this->getApiUrl() . '/v1/pay/invoices/' . rawurlencode($invoiceCode);
        $response = $this->request('GET', $endpoint, $apiKey);

        if (empty($response['ok']) || empty($response['invoice'])) {
            $error = isset($response['error']) ? (string) $response['error'] : 'Failed to fetch OxPay invoice.';
            throw new RuntimeException($error);
        }

        return (array) $response['invoice'];
    }

    /**
     * Verify HMAC-SHA256 webhook signature using constant-time hash_equals.
     */
    public function verifyWebhookSignature(string $rawBody, string $timestamp, string $signature): bool
    {
        $secret = $this->getWebhookSecret();
        if (trim($secret) === '') {
            return false;
        }
        if ($timestamp === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    /**
     * @param string $method
     * @param string $url
     * @param string $apiKey
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $url, string $apiKey, ?array $payload = null): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Unable to initialize cURL session.');
        }

        $headers = [
            'Accept: application/json',
            'X-OxPay-Key: ' . $apiKey,
        ];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CUSTOMREQUEST => $method,
        ];

        if ($payload !== null) {
            $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES);
            if ($jsonBody === false) {
                curl_close($ch);
                throw new RuntimeException('Failed to encode OxPay request payload.');
            }
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = $jsonBody;
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $rawResponse = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false) {
            Log::error('OxPay API cURL error', ['url' => $url, 'error' => $curlError]);
            throw new RuntimeException('OxPay API connection error: ' . $curlError);
        }

        $decoded = json_decode((string) $rawResponse, true);
        if (!is_array($decoded)) {
            Log::error('OxPay API invalid JSON', ['url' => $url, 'http_code' => $httpCode]);
            throw new RuntimeException('OxPay API returned invalid JSON (HTTP ' . $httpCode . ').');
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $message = isset($decoded['error']) ? (string) $decoded['error'] : 'OxPay API HTTP error ' . $httpCode;
            Log::error('OxPay API error response', ['url' => $url, 'http_code' => $httpCode, 'error' => $message]);
            throw new RuntimeException($message);
        }

        return $decoded;
    }
}
