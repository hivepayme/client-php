<?php

declare(strict_types=1);

namespace HivePay;

/**
 * Formatting utilities.
 */
final class Fee
{
    private const PRECISION = 1000;

    /**
     * Formats a satoshi amount string to a human-readable decimal string.
     *
     * @param string $satoshis Amount in satoshis as a string (e.g., "10500")
     * @param int $precision Number of decimal places (default: 3)
     * @return string Formatted amount string (e.g., "10.500")
     *
     * @example
     * Fee::formatSatoshis("10500");  // "10.500"
     * Fee::formatSatoshis("150");    // "0.150"
     * Fee::formatSatoshis("1");      // "0.001"
     */
    public static function formatSatoshis(string $satoshis, int $precision = 3): string
    {
        if (!is_numeric($satoshis)) {
            return '0.000';
        }

        return number_format((int) $satoshis / self::PRECISION, $precision, '.', '');
    }
}
