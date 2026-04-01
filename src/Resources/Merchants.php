<?php

declare(strict_types=1);

namespace HivePay\Resources;

use HivePay\HttpClient;
use HivePay\Transformer;

/**
 * Merchants resource for managing merchant accounts.
 *
 * @example
 * // Register a new merchant (no API key required)
 * $result = $hivepay->merchants->register([
 *     'name' => 'My Store',
 *     'iconUrl' => 'https://example.com/logo.png',
 *     'hiveAccount' => 'mystore',
 * ]);
 *
 * // Store the API key securely - it cannot be retrieved again!
 * $apiKey = $result['apiKey'];
 */
final class Merchants
{
    private const BASE_PATH = '/api/public/merchants';

    public function __construct(
        private readonly HttpClient $http,
    ) {}

    /**
     * Registers a new merchant account.
     * This endpoint does not require authentication.
     *
     * @param array{name: string, iconUrl: string, hiveAccount: string} $options
     * @return array{merchant: array, apiKey: string, webhookSecret: string}
     */
    public function register(array $options): array
    {
        $response = $this->http->post(self::BASE_PATH . '/register', [
            'name' => $options['name'],
            'iconUrl' => $options['iconUrl'],
            'hiveAccountName' => $options['hiveAccount'],
        ]);

        return [
            'merchant' => Transformer::toMerchant($response['merchant']),
            'apiKey' => $response['apiKey'],
            'webhookSecret' => $response['webhookSecret'],
        ];
    }

    /**
     * Retrieves merchant details by ID.
     *
     * @return array Merchant details
     */
    public function get(string $id): array
    {
        $response = $this->http->get(self::BASE_PATH . "/{$id}");

        return Transformer::toMerchant($response);
    }

    /**
     * Retrieves details of the merchant associated with the current API key.
     *
     * @return array Merchant details
     */
    public function getCurrent(): array
    {
        $response = $this->http->get(self::BASE_PATH . '/me');

        return Transformer::toMerchant($response);
    }

    /**
     * Updates merchant settings.
     *
     * @param array{iconUrl?: string, webhookUrl?: string, hiveAccount?: string, x402Enabled?: bool} $options
     * @return array Updated merchant details
     */
    public function update(string $id, array $options): array
    {
        $body = [];

        if (isset($options['iconUrl'])) {
            $body['iconUrl'] = $options['iconUrl'];
        }

        if (isset($options['webhookUrl'])) {
            $body['webhookUrl'] = $options['webhookUrl'];
        }

        if (isset($options['hiveAccount'])) {
            $body['hiveAccountName'] = $options['hiveAccount'];
        }

        if (array_key_exists('x402Enabled', $options)) {
            $body['x402Enabled'] = $options['x402Enabled'];
        }

        $response = $this->http->post(self::BASE_PATH . "/{$id}", $body);

        return Transformer::toMerchant($response);
    }
}
