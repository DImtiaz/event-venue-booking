<?php

namespace App\Support;

/**
 * Whole taka in English words, grouped the Bangladeshi way:
 * 1,25,000 → "One Lakh Twenty-Five Thousand Taka Only".
 */
class AmountInWords
{
    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function taka(int $amount): string
    {
        return ($amount === 0 ? 'Zero' : self::words($amount)).' Taka Only';
    }

    public static function words(int $n): string
    {
        $parts = [];

        foreach ([[10_000_000, 'Crore'], [100_000, 'Lakh'], [1_000, 'Thousand'], [100, 'Hundred']] as [$size, $name]) {
            if ($n >= $size) {
                // Crores can themselves run past 99 (e.g. 150 crore).
                $count = intdiv($n, $size);
                $parts[] = ($size === 10_000_000 ? self::words($count) : self::belowHundred($count)).' '.$name;
                $n %= $size;
            }
        }

        if ($n > 0) {
            $parts[] = self::belowHundred($n);
        }

        return implode(' ', $parts);
    }

    private static function belowHundred(int $n): string
    {
        if ($n < 20) {
            return self::ONES[$n];
        }

        return self::TENS[intdiv($n, 10)].($n % 10 ? '-'.self::ONES[$n % 10] : '');
    }
}
