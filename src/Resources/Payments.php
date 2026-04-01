<?php

declare(strict_types=1);

namespace HivePay\Resources;

use HivePay\HttpClient;
use HivePay\Transformer;

/**
 * Payments resource for managing payment sessions.
 *
 * @example
 * $payment = $hivepay->payments->create([
 *     'amount' => '10500',
 *     'currency' => 'HBD',
 *     'description' => 'Order #12345',
 * ]);
 *
 * header('Location: ' . $payment['checkoutUrl']);
 *
 * // Iterate through all payments
 * foreach ($hivepay->payments->iterate() as $payment) {
 *     echo $payment['id'] . ' ' . $payment['status'] . "\n";
 * }
 */
final class Payments
{
    private const BASE_PATH = '/api/public/payments';

    public function __construct(
        private readonly HttpClient $http,
    ) {}

    /**
     * Creates a new payment session.
     *
     * @param array{amount: string, currency: string, description: string} $options
     * @return array{id: string, slug: string, checkoutUrl: string, fee: string, net: string}
     */
    public function create(array $options): array
    {
        $response = $this->http->post(self::BASE_PATH . '/create', [
            'amount' => $options['amount'],
            'currency' => $options['currency'],
            'description' => $options['description'],
        ]);

        return Transformer::toCreatedPayment($response);
    }

    /**
     * Retrieves full details of a payment.
     *
     * @return array Payment details
     */
    public function get(string $id): array
    {
        $response = $this->http->get(self::BASE_PATH . "/{$id}");

        return Transformer::toPayment($response);
    }

    /**
     * Retrieves the current status of a payment.
     * Use this for polling to minimize data transfer.
     */
    public function getStatus(string $id): string
    {
        $response = $this->http->get(self::BASE_PATH . "/{$id}/status");

        return Transformer::toPaymentStatus($response);
    }

    /**
     * Retrieves the current fee rate for payments.
     */
    public function getFeeRate(): float
    {
        $response = $this->http->get(self::BASE_PATH . '/fee');

        return (float) $response['percentFee'];
    }

    /**
     * Waits for a payment to reach a terminal status.
     * Polls the status endpoint until completion, failure, expiry, or timeout.
     *
     * @param array{timeout?: int, interval?: int} $options
     *     timeout: Maximum time to wait in seconds (default: 300 = 5 minutes)
     *     interval: Polling interval in seconds (default: 2)
     */
    public function waitFor(string $id, array $options = []): string
    {
        $timeout = $options['timeout'] ?? 300;
        $interval = $options['interval'] ?? 2;
        $startTime = time();

        while (time() - $startTime < $timeout) {
            $status = $this->getStatus($id);

            if (Transformer::isTerminalStatus($status)) {
                return $status;
            }

            sleep($interval);
        }

        return $this->getStatus($id);
    }

    /**
     * Retrieves a paginated list of payments.
     *
     * @param array{page?: int, limit?: int} $options
     * @return array{data: array[], pagination: array{page: int, limit: int, total: int, totalPages: int}}
     */
    public function list(array $options = []): array
    {
        $page = $options['page'] ?? 1;
        $limit = $options['limit'] ?? 20;

        $response = $this->http->get(self::BASE_PATH . '/list', [
            'page' => $page,
            'limit' => $limit,
        ]);

        return [
            'data' => array_map(Transformer::toPayment(...), $response['data']),
            'pagination' => $response['pagination'],
        ];
    }

    /**
     * Verifies an x402 payment payload against a session without broadcasting.
     * Use this to check if a payment would succeed before settling.
     *
     * @param array{x402Version: int, scheme: string, network: string, payload: array{signedTransaction: array, nonce: string}} $paymentPayload
     * @return array{isValid: bool, invalidReason?: string, payer?: string}
     */
    public function x402Verify(string $sessionId, array $paymentPayload): array
    {
        return $this->http->post('/api/public/x402/verify', [
            'sessionId' => $sessionId,
            'paymentPayload' => $paymentPayload,
        ]);
    }

    /**
     * Settles an x402 payment for a session.
     * Verifies the signed transaction, broadcasts it to the Hive blockchain,
     * and marks the session as completed.
     *
     * @param array{x402Version: int, scheme: string, network: string, payload: array{signedTransaction: array, nonce: string}} $paymentPayload
     * @return array{success: bool, txId?: string, errorReason?: string, payer?: string}
     */
    public function x402Settle(string $sessionId, array $paymentPayload): array
    {
        return $this->http->post('/api/public/x402/settle', [
            'sessionId' => $sessionId,
            'paymentPayload' => $paymentPayload,
        ]);
    }

    /**
     * Returns a Generator for paginating through all payments.
     *
     * @param array{pageSize?: int} $options
     * @return \Generator<int, array> Yields payment arrays
     *
     * @example
     * foreach ($hivepay->payments->iterate() as $payment) {
     *     echo $payment['id'] . "\n";
     * }
     *
     * // With custom page size
     * foreach ($hivepay->payments->iterate(['pageSize' => 50]) as $payment) {
     *     processPayment($payment);
     * }
     */
    public function iterate(array $options = []): \Generator
    {
        $pageSize = $options['pageSize'] ?? 20;
        $currentPage = 1;

        while (true) {
            $result = $this->list(['page' => $currentPage, 'limit' => $pageSize]);

            foreach ($result['data'] as $item) {
                yield $item;
            }

            if ($currentPage >= $result['pagination']['totalPages']) {
                break;
            }

            $currentPage++;
        }
    }
}
