<?php

declare(strict_types=1);

namespace HivePay;

/**
 * Webhook signature verification and creation utilities.
 *
 * @internal
 */
final class Webhook
{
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
    public static function verify(string $secret, array $options): array
    {
        $payload = $options['payload'];
        $signature = $options['signature'];
        $timestamp = $options['timestamp'];
        $maxAge = $options['maxAge'] ?? 300_000;

        $timestampMs = filter_var($timestamp, FILTER_VALIDATE_INT);
        if ($timestampMs === false) {
            return [
                'valid' => false,
                'error' => 'Invalid timestamp format',
            ];
        }

        $age = (int) (microtime(true) * 1000) - $timestampMs;
        if ($age > $maxAge) {
            return [
                'valid' => false,
                'error' => sprintf(
                    'Webhook too old (%ds). Max age: %ds',
                    (int) round($age / 1000),
                    (int) round($maxAge / 1000),
                ),
            ];
        }

        $signedPayload = "{$timestamp}.{$payload}";
        $expectedSignature = hash_hmac('sha256', $signedPayload, $secret);

        if (!hash_equals($expectedSignature, $signature)) {
            return [
                'valid' => false,
                'error' => 'Invalid signature',
            ];
        }

        $parsedPayload = json_decode($payload, true);
        if ($parsedPayload === null && json_last_error() !== JSON_ERROR_NONE) {
            return [
                'valid' => false,
                'error' => 'Invalid JSON payload',
            ];
        }

        return [
            'valid' => true,
            'event' => Transformer::toWebhookEvent($parsedPayload, $timestampMs),
        ];
    }

    /**
     * Creates a webhook signature for testing purposes.
     *
     * @return array{signature: string, timestamp: string, body: string}
     */
    public static function createSignature(string $secret, mixed $payload): array
    {
        $timestamp = (string) (int) (microtime(true) * 1000);
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signedPayload = "{$timestamp}.{$body}";
        $signature = hash_hmac('sha256', $signedPayload, $secret);

        return [
            'signature' => $signature,
            'timestamp' => $timestamp,
            'body' => $body,
        ];
    }
}
