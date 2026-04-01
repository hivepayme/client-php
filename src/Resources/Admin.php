<?php

declare(strict_types=1);

namespace HivePay\Resources;

use HivePay\HttpClient;
use HivePay\Transformer;

/**
 * Admin resource for administrative operations.
 * These endpoints require admin privileges.
 *
 * @example
 * // Iterate through all merchants
 * foreach ($hivepay->admin->iterateMerchants() as $merchant) {
 *     echo $merchant['name'] . ' ' . ($merchant['isActive'] ? 'active' : 'inactive') . "\n";
 * }
 *
 * // Activate/deactivate a merchant
 * $hivepay->admin->setActive('merchant_id', true);
 */
final class Admin
{
    private const BASE_PATH = '/api/admin';

    public function __construct(
        private readonly HttpClient $http,
    ) {}

    /**
     * Activates or deactivates a merchant account.
     *
     * @return array AdminMerchant details
     */
    public function setActive(string $merchantId, bool $active): array
    {
        $response = $this->http->request([
            'method' => 'POST',
            'path' => self::BASE_PATH . '/merchants/change-status',
            'params' => ['merchantId' => $merchantId],
            'body' => ['role' => $active ? 'user' : 'nonActive'],
        ]);

        return Transformer::toAdminMerchant($response);
    }

    /**
     * Retrieves a paginated list of merchants.
     *
     * @param array{page?: int, limit?: int, query?: string} $options
     * @return array{data: array[], pagination: array{page: int, limit: int, total: int, totalPages: int}}
     */
    public function listMerchants(array $options = []): array
    {
        $page = $options['page'] ?? 1;
        $limit = $options['limit'] ?? 20;
        $query = $options['query'] ?? null;

        $response = $this->http->get(self::BASE_PATH . '/merchants/list', [
            'page' => $page,
            'limit' => $limit,
            'query' => $query,
        ]);

        return [
            'data' => array_map(Transformer::toAdminMerchant(...), $response['data']),
            'pagination' => $response['pagination'],
        ];
    }

    /**
     * Returns a Generator for paginating through all merchants.
     *
     * @param array{pageSize?: int, query?: string} $options
     * @return \Generator<int, array> Yields AdminMerchant arrays
     *
     * @example
     * foreach ($hivepay->admin->iterateMerchants() as $merchant) {
     *     echo $merchant['id'] . ' ' . $merchant['name'] . "\n";
     * }
     *
     * // With search query and custom page size
     * foreach ($hivepay->admin->iterateMerchants(['query' => 'store', 'pageSize' => 50]) as $merchant) {
     *     echo $merchant['name'] . "\n";
     * }
     */
    public function iterateMerchants(array $options = []): \Generator
    {
        $pageSize = $options['pageSize'] ?? 20;
        $query = $options['query'] ?? null;
        $currentPage = 1;

        while (true) {
            $result = $this->listMerchants([
                'page' => $currentPage,
                'limit' => $pageSize,
                'query' => $query,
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
}
