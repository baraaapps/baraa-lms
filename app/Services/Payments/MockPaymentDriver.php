<?php

namespace App\Services\Payments;

/**
 * Local mock payment driver interface. No external API calls —
 * every driver only simulates a successful charge locally.
 */
interface MockPaymentDriver
{
    /**
     * @return array{status: string, reference: string}
     */
    public function charge(float $amount, array $data): array;
}
