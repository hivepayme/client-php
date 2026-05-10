<?php

declare(strict_types=1);

namespace HivePay;

use HivePay\Resources\Admin;
use HivePay\Resources\Billing;
use HivePay\Resources\Merchants;
use HivePay\Resources\Payments;

/**
 * HivePay API Client.
 *
 * The main class for interacting with the HivePay payment gateway API.
 * Provides access to payments, merchants, and admin resources.
 *
 * @example
 * $hivepay = new HivePay(['apiKey' => 'sk_live_xxx']);
 *
 * // Create a payment
 * $payment = $hivepay->payments->create([
 *     'amount' => '10500',
 *     'currency' => 'HBD',
 *     'description' => 'Order #12345',
 * ]);
 *
 * // Redirect to checkout
 * header('Location: ' . $payment['checkoutUrl']);
 */
final class HivePay
{
    public const DEFAULT_ENDPOINT = 'https://hivepay.me';

    public readonly Payments $payments;
    public readonly Merchants $merchants;
    public readonly Admin $admin;
    public readonly Billing $billing;

    private readonly HttpClient $http;
    private readonly ?string $apiKey;
    private readonly ?string $webhookSecret;

    /**
     * @param array{
     *     endpoint?: string,
     *     apiKey?: string,
     *     webhookSecret?: string,
     *     timeout?: int,
     * } $config
     */
    public function __construct(array $config = [])
    {
        $baseUrl = $this->normalizeEndpoint($config['endpoint'] ?? self::DEFAULT_ENDPOINT);

        $this->apiKey = $config['apiKey'] ?? null;
        $this->webhookSecret = $config['webhookSecret'] ?? null;
        $this->http = new HttpClient(
            baseUrl: $baseUrl,
            apiKey: $this->apiKey,
            timeout: $config['timeout'] ?? 30,
        );

        $this->payments = new Payments($this->http);
        $this->merchants = new Merchants($this->http);
        $this->admin = new Admin($this->http);
        $this->billing = new Billing($this->http);
    }

    /**
     * Creates a new client instance with a different API key.
     */
    public function withApiKey(string $apiKey): self
    {
        return new self([
            'endpoint' => self::DEFAULT_ENDPOINT,
            'apiKey' => $apiKey,
            'webhookSecret' => $this->webhookSecret,
            'timeout' => $this->http->getTimeout(),
        ]);
    }

    /**
     * Verifies a webhook signature and parses the event.
     *
     * @param array{
     *     payload: string,
     *     signature: string,
     *     timestamp: string,
     *     maxAge?: int,
     * } $options
     * @return array{valid: bool, event?: array, error?: string}
     */
    public function verifyWebhook(array $options): array
    {
        $secret = $this->webhookSecret ?? $this->apiKey;

        if ($secret === null) {
            throw new HivePayError(
                'A webhook secret or API key is required to verify webhooks. Initialize the client with a webhookSecret (recommended) or apiKey.',
                'AUTHENTICATION_ERROR',
            );
        }

        return Webhook::verify($secret, $options);
    }

    /**
     * Creates a webhook signature for testing purposes.
     *
     * @return array{signature: string, timestamp: string, body: string}
     */
    public function createTestWebhook(mixed $payload): array
    {
        $secret = $this->webhookSecret ?? $this->apiKey;

        if ($secret === null) {
            throw new HivePayError(
                'A webhook secret or API key is required to create test webhooks. Initialize the client with a webhookSecret (recommended) or apiKey.',
                'AUTHENTICATION_ERROR',
            );
        }

        return Webhook::createSignature($secret, $payload);
    }

    private function normalizeEndpoint(string $endpoint): string
    {
        $url = rtrim($endpoint, '/');

        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            $url = "https://{$url}";
        }

        if (!str_ends_with($url, '/api/public')) {
            $url = "{$url}/api/public";
        }

        return $url;
    }
}
