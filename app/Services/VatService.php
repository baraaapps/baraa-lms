<?php

namespace App\Services;

/**
 * Saudi VAT (15%). Prices stored in DB are VAT-exclusive;
 * the storefront displays VAT-inclusive (×1.15).
 */
class VatService
{
    public const RATE = 0.15;

    public static function netFromGross(float $gross): float
    {
        return round($gross / (1 + self::RATE), 2);
    }

    public static function vatOnNet(float $net): float
    {
        return round($net * self::RATE, 2);
    }

    public static function grossFromNet(float $net): float
    {
        return round($net + self::vatOnNet($net), 2);
    }

    /** @return array{net: float, vat: float, gross: float} */
    public static function split(float $gross): array
    {
        $net = self::netFromGross($gross);
        // Derive VAT as the remainder so net + vat === gross exactly.
        $vat = round($gross - $net, 2);

        return ['net' => $net, 'vat' => $vat, 'gross' => round($net + $vat, 2)];
    }
}
