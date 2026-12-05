<?php

namespace App\Services\Payments;

/** Mock Apple Pay driver (local simulation only — no external calls). */
class ApplePayDriver implements MockPaymentDriver
{
    use BuildsPaymentReference;

    public function charge(float $amount, array $data): array
    {
        return ['status' => 'success', 'reference' => $this->reference('APPLEPAY')];
    }
}
