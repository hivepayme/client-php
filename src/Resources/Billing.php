<?php

declare(strict_types=1);

namespace HivePay\Resources;

use HivePay\HttpClient;
use HivePay\Transformer;

/**
 * Billing resource for subscription billing.
 *
 * Merchants use {@see self::getMine()} to read their own billing status.
 * Admin endpoints require an admin API key.
 *
 * @example
 * // Merchant view
 * $summary = $hivepay->billing->getMine();
 * foreach ($summary['outstandingInvoices'] as $invoice) {
 *     echo $invoice['invoicePaymentUrl'] . "\n";
 * }
 *
 * // Admin view
 * $overview = $hivepay->billing->getOverview();
 * echo $overview['totals']['merchantsBehindCount'] . " merchants behind\n";
 */
final class Billing
{
    private const PUBLIC_BASE_PATH = '/api/public/billing';
    private const ADMIN_BASE_PATH = '/api/admin/billing';

    public function __construct(
        private readonly HttpClient $http,
    ) {}

    /**
     * Returns the calling merchant's billing summary.
     *
     * Includes the running current-month volume, the projected invoice for
     * the current period, and the full history of outstanding and paid
     * invoices. Outstanding invoices include `invoicePaymentUrl` — a hosted
     * URL the merchant can open or share to pay the invoice.
     */
    public function getMine(): array
    {
        $response = $this->http->get(self::PUBLIC_BASE_PATH . '/me');

        return Transformer::toMerchantBillingSummary($response);
    }

    /**
     * Retrieves the admin billing overview — aggregate stats plus a per-merchant
     * breakdown highlighting which merchants are behind on invoices.
     */
    public function getOverview(): array
    {
        return $this->http->get(self::ADMIN_BASE_PATH . '/overview');
    }

    /**
     * Retrieves the billing summary for a specific merchant (admin only).
     */
    public function getMerchantSummary(string $merchantId): array
    {
        $response = $this->http->get(self::ADMIN_BASE_PATH . '/merchant/' . $merchantId);

        return Transformer::toMerchantBillingSummary($response);
    }

    /**
     * Retrieves a paginated list of all billing periods across merchants (admin only).
     *
     * @param array{page?: int, limit?: int, merchantId?: string, status?: string} $options
     */
    public function listPeriods(array $options = []): array
    {
        $page = $options['page'] ?? 1;
        $limit = $options['limit'] ?? 20;
        $merchantId = $options['merchantId'] ?? null;
        $status = $options['status'] ?? null;

        $response = $this->http->get(self::ADMIN_BASE_PATH . '/periods', [
            'page' => $page,
            'limit' => $limit,
            'merchantId' => $merchantId,
            'status' => $status,
        ]);

        return [
            'data' => array_map(Transformer::toAdminBillingPeriod(...), $response['data']),
            'pagination' => $response['pagination'],
        ];
    }

    /**
     * Iterates through all billing periods matching the given filters (admin only).
     *
     * @param array{limit?: int, merchantId?: string, status?: string} $options
     * @return \Generator<int, array>
     */
    public function iteratePeriods(array $options = []): \Generator
    {
        $limit = $options['limit'] ?? 20;
        $merchantId = $options['merchantId'] ?? null;
        $status = $options['status'] ?? null;
        $currentPage = 1;

        while (true) {
            $result = $this->listPeriods([
                'page' => $currentPage,
                'limit' => $limit,
                'merchantId' => $merchantId,
                'status' => $status,
            ]);

            foreach ($result['data'] as $item) {
                yield $item;
            }

            if ($currentPage >= $result['pagination']['totalPages']) {
                break;
            }

            $currentPage++;
        }
    }

    /**
     * Returns the current fee tier schedule (admin only).
     */
    public function getTiers(): array
    {
        return $this->http->get(self::ADMIN_BASE_PATH . '/tiers');
    }

    /**
     * Replaces the fee tier schedule (admin only).
     * Tiers must be contiguous starting at 0; only the last tier may have a null upper bound.
     *
     * @param array<int, array{minVolumeCents: int, maxVolumeCents: ?int, percentFee: float}> $tiers
     */
    public function setTiers(array $tiers): array
    {
        return $this->http->request([
            'method' => 'PUT',
            'path' => self::ADMIN_BASE_PATH . '/tiers',
            'body' => ['tiers' => $tiers],
        ]);
    }

    /**
     * Generates monthly invoices for a given month (admin only). Idempotent.
     *
     * @param array{month: int, year: int} $options
     */
    public function generateInvoices(array $options): array
    {
        return $this->http->post(self::ADMIN_BASE_PATH . '/generate-invoices', [
            'month' => $options['month'],
            'year' => $options['year'],
        ]);
    }
}
