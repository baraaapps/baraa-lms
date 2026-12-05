<?php

namespace App\Services\Payments;

/** Mock mada driver (local simulation only — no external calls). */
class MadaDriver implements MockPaymentDriver
{
    use BuildsPaymentReference;

    public function charge(float $amount, array $data): array
    {
        return ['status' => 'success', 'reference' => $this->reference('MADA')];
    }
}
