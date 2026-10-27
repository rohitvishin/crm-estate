<?php

namespace App\Support;

class PaymentPercentage
{
    public static function toBasisPoints(string $percentage): int
    {
        [$whole, $fraction] = array_pad(explode('.', $percentage, 2), 2, '');

        return ((int) $whole * 10_000) + (int) str_pad($fraction, 4, '0');
    }

    /**
     * @param  iterable<string|int|float|null>  $percentages
     */
    public static function totalBasisPoints(iterable $percentages): int
    {
        $total = 0;
        foreach ($percentages as $percentage) {
            $total += self::toBasisPoints((string) $percentage);
        }

        return $total;
    }
}
