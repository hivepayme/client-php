<?php

declare(strict_types=1);

namespace HivePay;

/**
 * Error codes for HivePay API errors.
 */
final class HivePayErrorCode
{
    public const NETWORK_ERROR = 'NETWORK_ERROR';
    public const API_ERROR = 'API_ERROR';
    public const AUTHENTICATION_ERROR = 'AUTHENTICATION_ERROR';
    public const FORBIDDEN_ERROR = 'FORBIDDEN_ERROR';
    public const NOT_FOUND_ERROR = 'NOT_FOUND_ERROR';
    public const VALIDATION_ERROR = 'VALIDATION_ERROR';
    public const RATE_LIMIT_ERROR = 'RATE_LIMIT_ERROR';
    public const SERVER_ERROR = 'SERVER_ERROR';
    public const UNKNOWN_ERROR = 'UNKNOWN_ERROR';

    public const CODES = [
        self::NETWORK_ERROR,
        self::API_ERROR,
        self::AUTHENTICATION_ERROR,
        self::FORBIDDEN_ERROR,
        self::NOT_FOUND_ERROR,
        self::VALIDATION_ERROR,
        self::RATE_LIMIT_ERROR,
        self::SERVER_ERROR,
        self::UNKNOWN_ERROR,
    ];

    /**
     * Maps HTTP status codes to error codes.
     */
    public static function fromStatusCode(int $statusCode): string
    {
        return match (true) {
            $statusCode === 400 => self::VALIDATION_ERROR,
            $statusCode === 401 => self::AUTHENTICATION_ERROR,
            $statusCode === 403 => self::FORBIDDEN_ERROR,
            $statusCode === 404 => self::NOT_FOUND_ERROR,
            $statusCode === 429 => self::RATE_LIMIT_ERROR,
            $statusCode >= 500 => self::SERVER_ERROR,
            default => self::API_ERROR,
        };
    }
}
