<?php

declare(strict_types=1);

namespace HivePay;

/**
 * Converts between internal API types and public client types.
 *
 * @internal
 */
final class Transformer
{
    private const TERMINAL_STATUSES = ['completed', 'failed', 'expired', 'cancelled'];

    /**
     * Maps API status strings to client PaymentStatus.
     * Normalizes cancelled variants to single 'cancelled' status.
     */
    public static function normalizePaymentStatus(string $apiStatus): string
    {
        return match ($apiStatus) {
            'pending' => 'pending',
            'processing' => 'processing',
            'completed' => 'completed',
            'failed' => 'failed',
            'expired' => 'expired',
            'user_cancelled', 'system_cancelled' => 'cancelled',
            default => 'pending',
        };
    }

    /**
     * Transforms API payment session to client Payment type.
     *
     * @return array{
     *     id: string,
     *     slug: string,
     *     amount: array{raw: string, formatted: string, currency: string, usdCents: int},
     *     provider: array{id: ?string},
     *     internalId: ?string,
     *     merchant: array{id: string, name: string, iconUrl: ?string},
     *     description: string,
     *     status: string,
     *     redirectUrl: ?string,
     *     expiresAt: \DateTimeImmutable,
     *     createdAt: \DateTimeImmutable,
     *     updatedAt: \DateTimeImmutable,
     * }
     */
    public static function toPayment(array $api): array
    {
        return [
            'id' => $api['id'],
            'slug' => $api['slug'],
            'amount' => [
                'raw' => $api['amount'],
                'formatted' => $api['amountFormatted'],
                'currency' => $api['currency'],
                'usdCents' => $api['usdEquivalentCents'],
            ],
            'provider' => [
                'id' => $api['providerId'] ?? null,
            ],
            'internalId' => $api['internalId'] ?? null,
            'merchant' => [
                'id' => $api['merchantId'],
                'name' => $api['merchantName'],
                'iconUrl' => $api['merchantIconUrl'] ?? null,
            ],
            'description' => $api['description'],
            'status' => self::normalizePaymentStatus($api['status']),
            'redirectUrl' => $api['redirectionUrl'] ?? null,
            'expiresAt' => new \DateTimeImmutable($api['expiresAt']),
            'createdAt' => new \DateTimeImmutable($api['createdAt']),
            'updatedAt' => new \DateTimeImmutable($api['updatedAt']),
        ];
    }

    /**
     * Transforms API create payment response to client CreatedPayment type.
     *
     * @return array{id: string, slug: string, checkoutUrl: string}
     */
    public static function toCreatedPayment(array $api): array
    {
        return [
            'id' => $api['id'],
            'slug' => $api['slug'],
            'checkoutUrl' => $api['redirectUrl'],
        ];
    }

    /**
     * Transforms API payment status response to client PaymentStatus.
     */
    public static function toPaymentStatus(array $api): string
    {
        return self::normalizePaymentStatus($api['status']);
    }

    /**
     * Transforms API merchant to client Merchant type.
     *
     * @return array{
     *     id: string,
     *     name: string,
     *     iconUrl: ?string,
     *     isActive: bool,
     *     hiveAccount: string,
     *     webhookUrl: ?string,
     *     x402Enabled: bool,
     *     createdAt: \DateTimeImmutable,
     * }
     */
    public static function toMerchant(array $api): array
    {
        return [
            'id' => $api['id'],
            'name' => $api['name'],
            'iconUrl' => $api['iconUrl'] ?? null,
            'isActive' => $api['active'],
            'hiveAccount' => $api['hiveAccountName'],
            'webhookUrl' => $api['webhookUrl'] ?? null,
            'x402Enabled' => $api['x402Enabled'],
            'createdAt' => new \DateTimeImmutable($api['createdAt']),
        ];
    }

    /**
     * Transforms API merchant to client AdminMerchant type.
     *
     * @return array{
     *     id: string,
     *     name: string,
     *     iconUrl: ?string,
     *     isActive: bool,
     *     hiveAccount: string,
     *     webhookUrl: ?string,
     *     x402Enabled: bool,
     *     createdAt: \DateTimeImmutable,
     *     isAdmin: bool,
     * }
     */
    public static function toAdminMerchant(array $api): array
    {
        return [
            ...self::toMerchant($api),
            'isAdmin' => in_array('admin', $api['privileges'] ?? [], true),
        ];
    }

    /**
     * Transforms API webhook payload to client WebhookEvent type.
     *
     * @return array{
     *     type: string,
     *     data: array{paymentId: string, status: string},
     *     timestamp: \DateTimeImmutable,
     * }
     */
    public static function toWebhookEvent(array $api, int $timestampMs): array
    {
        return [
            'type' => $api['type'],
            'data' => [
                'paymentId' => $api['data']['id'],
                'status' => self::normalizePaymentStatus($api['data']['status']),
            ],
            'timestamp' => \DateTimeImmutable::createFromFormat(
                'U.u',
                sprintf('%d.%03d', intdiv($timestampMs, 1000), $timestampMs % 1000),
            ),
        ];
    }

    /**
     * Checks if a payment status is terminal (no more changes expected).
     */
    public static function isTerminalStatus(string $status): bool
    {
        return in_array($status, self::TERMINAL_STATUSES, true);
    }

    /**
     * Transforms an API billing period.
     *
     * @return array{
     *     id: string,
     *     periodStart: \DateTimeImmutable,
     *     periodEnd: \DateTimeImmutable,
     *     totalVolumeCents: int,
     *     transactionCount: int,
     *     invoiceAmountCents: int,
     *     status: string,
     *     invoiceSessionId: ?string,
     *     invoiceSlug: ?string,
     *     invoicePaymentUrl: ?string,
     *     createdAt: \DateTimeImmutable,
     *     updatedAt: \DateTimeImmutable,
     * }
     */
    public static function toBillingPeriod(array $api): array
    {
        return [
            'id' => $api['id'],
            'periodStart' => new \DateTimeImmutable($api['periodStart']),
            'periodEnd' => new \DateTimeImmutable($api['periodEnd']),
            'totalVolumeCents' => $api['totalVolumeCents'],
            'transactionCount' => $api['transactionCount'],
            'invoiceAmountCents' => $api['invoiceAmountCents'],
            'status' => $api['status'],
            'invoiceSessionId' => $api['invoiceSessionId'] ?? null,
            'invoiceSlug' => $api['invoiceSlug'] ?? null,
            'invoicePaymentUrl' => $api['invoicePaymentUrl'] ?? null,
            'createdAt' => new \DateTimeImmutable($api['createdAt']),
            'updatedAt' => new \DateTimeImmutable($api['updatedAt']),
        ];
    }

    /**
     * Transforms an admin API billing period (includes merchant fields).
     */
    public static function toAdminBillingPeriod(array $api): array
    {
        return [
            ...self::toBillingPeriod($api),
            'merchantId' => $api['merchantId'],
            'merchantName' => $api['merchantName'] ?? null,
            'merchantHiveAccountName' => $api['merchantHiveAccountName'] ?? null,
            'merchantIconUrl' => $api['merchantIconUrl'] ?? null,
        ];
    }

    /**
     * Transforms an API merchant billing summary.
     */
    public static function toMerchantBillingSummary(array $api): array
    {
        return [
            'merchantId' => $api['merchantId'],
            'merchantName' => $api['merchantName'],
            'currentMonth' => [
                'periodStart' => new \DateTimeImmutable($api['currentMonth']['periodStart']),
                'periodEnd' => new \DateTimeImmutable($api['currentMonth']['periodEnd']),
                'totalVolumeCents' => $api['currentMonth']['totalVolumeCents'],
                'transactionCount' => $api['currentMonth']['transactionCount'],
                'projectedInvoiceCents' => $api['currentMonth']['projectedInvoiceCents'],
            ],
            'outstandingInvoices' => array_map(self::toBillingPeriod(...), $api['outstandingInvoices']),
            'paidInvoices' => array_map(self::toBillingPeriod(...), $api['paidInvoices']),
            'outstandingAmountCents' => $api['outstandingAmountCents'],
            'totalPaidCents' => $api['totalPaidCents'],
        ];
    }
}
