<?php

declare(strict_types=1);

namespace HivePay;

/**
 * Low-level HTTP client for making API requests.
 *
 * @internal
 */
final class HttpClient
{
    private readonly string $baseUrl;
    private readonly ?string $apiKey;
    private readonly int $timeout;

    public function __construct(
        string $baseUrl,
        ?string $apiKey = null,
        int $timeout = 30,
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->timeout = $timeout;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    /**
     * Creates a new HttpClient with a different API key.
     */
    public function withApiKey(string $apiKey): self
    {
        return new self(
            baseUrl: $this->baseUrl,
            apiKey: $apiKey,
            timeout: $this->timeout,
        );
    }

    /**
     * Makes an HTTP request to the API.
     *
     * @param array{
     *     method: string,
     *     path: string,
     *     params?: array<string, string|int|bool|null>,
     *     body?: mixed,
     *     headers?: array<string, string>,
     *     timeout?: int,
     * } $config
     * @return mixed Decoded JSON response
     *
     * @throws HivePayError
     */
    public function request(array $config): mixed
    {
        $url = $this->buildUrl($config['path'], $config['params'] ?? null);
        $headers = $this->buildHeaders($config['headers'] ?? null);
        $timeout = $config['timeout'] ?? $this->timeout;

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min($timeout, 10),
            CURLOPT_HTTPHEADER => $this->formatHeaders($headers),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_ENCODING => '',
        ]);

        $method = strtoupper($config['method']);
        match ($method) {
            'GET' => null,
            'POST' => $this->configurePOST($ch, $config['body'] ?? null),
            'PUT' => $this->configurePUT($ch, $config['body'] ?? null),
            'PATCH' => $this->configurePATCH($ch, $config['body'] ?? null),
            'DELETE' => curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE'),
            default => curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method),
        };

        $responseBody = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        if ($curlErrno !== 0) {
            if ($curlErrno === CURLE_OPERATION_TIMEDOUT) {
                throw new HivePayError(
                    "Request timed out after {$timeout}s",
                    'NETWORK_ERROR',
                );
            }

            throw HivePayError::fromNetworkError($curlError ?: 'Network request failed');
        }

        if ($httpCode >= 400) {
            $this->handleErrorResponse($httpCode, (string) $responseBody);
        }

        if ($responseBody === '' || $responseBody === false) {
            return null;
        }

        $decoded = json_decode((string) $responseBody, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }

    /**
     * Convenience method for GET requests.
     *
     * @param array<string, string|int|bool|null>|null $params
     */
    public function get(string $path, ?array $params = null): mixed
    {
        return $this->request(['method' => 'GET', 'path' => $path, 'params' => $params]);
    }

    /**
     * Convenience method for POST requests.
     */
    public function post(string $path, mixed $body = null): mixed
    {
        return $this->request(['method' => 'POST', 'path' => $path, 'body' => $body]);
    }

    private function buildUrl(string $path, ?array $params): string
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');

        if ($params !== null) {
            $filtered = array_filter($params, static fn ($v) => $v !== null);

            if ($filtered !== []) {
                $query = http_build_query(
                    array_map(static fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, $filtered),
                );
                $url .= '?' . $query;
            }
        }

        return $url;
    }

    /**
     * @return array<string, string>
     */
    private function buildHeaders(?array $additional): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if ($this->apiKey !== null) {
            $headers['X-API-Key'] = $this->apiKey;
        }

        if ($additional !== null) {
            $headers = array_merge($headers, $additional);
        }

        return $headers;
    }

    /**
     * @return string[]
     */
    private function formatHeaders(array $headers): array
    {
        $formatted = [];

        foreach ($headers as $key => $value) {
            $formatted[] = "{$key}: {$value}";
        }

        return $formatted;
    }

    /** @param \CurlHandle $ch */
    private function configurePOST($ch, mixed $body): void
    {
        curl_setopt($ch, CURLOPT_POST, true);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }
    }

    /** @param \CurlHandle $ch */
    private function configurePUT($ch, mixed $body): void
    {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }
    }

    /** @param \CurlHandle $ch */
    private function configurePATCH($ch, mixed $body): void
    {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }
    }

    /** @throws HivePayError */
    private function handleErrorResponse(int $httpCode, string $responseBody): never
    {
        $errorBody = null;

        if ($responseBody !== '') {
            $errorBody = json_decode($responseBody, true);
        }

        $statusCode = $errorBody['statusCode'] ?? $httpCode;
        $statusMessage = $errorBody['statusMessage'] ?? 'Unknown error';

        throw HivePayError::fromApiResponse([
            'statusCode' => $statusCode,
            'statusMessage' => $statusMessage,
        ]);
    }
}
