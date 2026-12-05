<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\EnrollmentPayment;
use App\Services\Payments\ApplePayDriver;
use App\Services\Payments\CashDriver;
use App\Services\Payments\MadaDriver;
use App\Services\Payments\MockPaymentDriver;
use InvalidArgumentException;

class PaymentService
{
    public function driver(string $method): MockPaymentDriver
    {
        return match ($method) {
            'mada' => new MadaDriver,
            'apple_pay' => new ApplePayDriver,
            'cash' => new CashDriver,
            default => throw new InvalidArgumentException("طريقة الدفع غير مدعومة: {$method}"),
        };
    }

    /**
     * Charge the enrollment total through the mock driver and record
     * the payment. Cash payments are recorded with status `pending`.
     */
    public function pay(Enrollment $enrollment, string $method, array $data = []): EnrollmentPayment
    {
        $result = $this->driver($method)->charge((float) $enrollment->total_amount, $data);

        if (($result['status'] ?? null) !== 'success') {
            throw new InvalidArgumentException('فشلت عملية الدفع');
        }

        return $enrollment->payments()->create([
            'method' => $method,
            'reference' => $result['reference'],
            'amount' => $enrollment->total_amount,
            'status' => $method === 'cash' ? 'pending' : 'success',
        ]);
    }
}
