<?php

namespace App\Services\Payments;

/**
 * Cash on delivery / «الدفع نقداً».
 * The charge is recorded locally as a success, but PaymentService
 * stores the enrollment payment with status `pending` (awaiting
 * confirmation); the enrollment itself is still created as active.
 */
class CashDriver implements MockPaymentDriver
{
    use BuildsPaymentReference;

    public function charge(float $amount, array $data): array
    {
        return ['status' => 'success', 'reference' => $this->reference('CASH')];
    }
}
