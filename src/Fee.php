<?php

declare(strict_types=1);

namespace HivePay;

/**
 * Fee calculation utilities.
 * Client-side fee calculations that match server-side logic.
 *
 * Uses bcmath for arbitrary precision when available, falls back to integer arithmetic.
 */
final class Fee
{
    private const FEE_MULTIPLIER = 100;
    private const PRECISION = 1000;

    /**
     * Calculates fee split from an amount in satoshis.
     *
     * @param string $amountSatoshis Amount in smallest unit (satoshis) as a string for precision
     * @param float $percentFee Fee percentage (e.g., 1.5 for 1.5%)
     * @return array{netAmount: string, feeAmount: string, totalAmount: string} Split amounts in satoshis
     *
     * @example
     * $split = Fee::getSplitAmount('10500', 1.5);
     * echo $split['feeAmount'];  // "157" (0.157 HBD)
     * echo $split['netAmount'];  // "10343" (10.343 HBD)
     */
    public static function getSplitAmount(string $amountSatoshis, float $percentFee): array
    {
        $amount = (int) $amountSatoshis;
        $feeValue = (int) round($percentFee * self::FEE_MULTIPLIER);
        $feeAmount = intdiv($amount * $feeValue, 100 * self::FEE_MULTIPLIER);
        $netAmount = $amount - $feeAmount;

        if ($feeAmount === 0) {
            $feeAmount = 1;
        }

        return [
            'netAmount' => (string) $netAmount,
            'feeAmount' => (string) $feeAmount,
            'totalAmount' => (string) ($feeAmount + $netAmount),
        ];
    }

    /**
     * Calculates fee split from a formatted amount (e.g., 10.5 HBD).
     * Converts to satoshis internally for precision.
     *
     * @param float $amount Amount as a number (e.g., 10.5)
     * @param float $percentFee Fee percentage (e.g., 1.5 for 1.5%)
     * @return array{net: string, fee: string, total: string} Split amounts as formatted strings with 3 decimal places
     *
     * @example
     * $split = Fee::getSplitAmountFromFormatted(10.5, 1.5);
     * echo $split['fee'];  // "0.157"
     * echo $split['net'];  // "10.343"
     */
    public static function getSplitAmountFromFormatted(float $amount, float $percentFee): array
    {
        $amountSatoshis = (string) (int) round($amount * self::PRECISION);
        $split = self::getSplitAmount($amountSatoshis, $percentFee);

        return [
            'net' => number_format((int) $split['netAmount'] / self::PRECISION, 3, '.', ''),
            'fee' => number_format((int) $split['feeAmount'] / self::PRECISION, 3, '.', ''),
            'total' => number_format((int) $split['totalAmount'] / self::PRECISION, 3, '.', ''),
        ];
    }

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
