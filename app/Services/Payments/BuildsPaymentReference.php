<?php

namespace App\Services\Payments;

/** Builds payment references: PAY-{DRIVER}-{8 random alnum uppercase}. */
trait BuildsPaymentReference
{
    protected function reference(string $driver): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $random = '';

        for ($i = 0; $i < 8; $i++) {
            $random .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'PAY-'.$driver.'-'.$random;
    }
}
