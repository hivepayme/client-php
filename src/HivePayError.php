<?php

declare(strict_types=1);

namespace HivePay;

/**
 * Base error class for all HivePay API errors.
 *
 * @example
 * try {
 *     $hivepay->payments->get('invalid-id');
 * } catch (HivePayError $e) {
 *     echo $e->errorCode;  // 'NOT_FOUND_ERROR'
 *     echo $e->statusCode; // 404
 * }
 *
 * @property-read string $errorCode Error code for programmatic error handling
 * @property-read ?int $statusCode HTTP status code if available
 * @property-read ?array $response Original error response from the API
 */
class HivePayError extends \RuntimeException
{
    /** Error code for programmatic error handling. */
    public readonly string $errorCode;

    /** HTTP status code if available. */
    public readonly ?int $statusCode;

    /** Original error response from the API. */
    public readonly ?array $response;

    public function __construct(
        string $message,
        string $errorCode,
        ?int $statusCode = null,
        ?array $response = null,
    ) {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->statusCode = $statusCode;
        $this->response = $response;
    }

    /**
     * Creates a HivePayError from an API error response.
     *
     * @param array{statusCode: int, statusMessage: string} $response
     */
    public static function fromApiResponse(array $response): self
    {
        $code = HivePayErrorCode::fromStatusCode($response['statusCode']);

        return new self(
            $response['statusMessage'],
            $code,
            $response['statusCode'],
            $response,
        );
    }

    /**
     * Creates a HivePayError from a network error.
     */
    public static function fromNetworkError(string|\Throwable $error): self
    {
        $message = $error instanceof \Throwable ? $error->getMessage() : $error;

        return new self($message, HivePayErrorCode::NETWORK_ERROR);
    }

    /**
     * Check if error is a specific type.
     */
    public function is(string $errorCode): bool
    {
        return $this->errorCode === $errorCode;
    }

    public function isAuthError(): bool
    {
        return $this->errorCode === HivePayErrorCode::AUTHENTICATION_ERROR;
    }

    public function isNotFound(): bool
    {
        return $this->errorCode === HivePayErrorCode::NOT_FOUND_ERROR;
    }

    public function isValidation(): bool
    {
        return $this->errorCode === HivePayErrorCode::VALIDATION_ERROR;
    }

    public function isRateLimited(): bool
    {
        return $this->errorCode === HivePayErrorCode::RATE_LIMIT_ERROR;
    }
}
