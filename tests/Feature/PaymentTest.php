<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Services\Payments\ApplePayDriver;
use App\Services\Payments\CashDriver;
use App\Services\Payments\MadaDriver;
use App\Services\PaymentService;
use App\Services\VatService;
use InvalidArgumentException;

class PaymentTest extends EnrollmentTestBase
{
    public function test_vat_rate_and_math(): void
    {
        $this->assertSame(0.15, VatService::RATE);
        $this->assertEquals(37.35, VatService::vatOnNet(249.00));
        $this->assertEquals(286.35, VatService::grossFromNet(249.00));
        $this->assertEquals(249.00, VatService::netFromGross(286.35));
        $this->assertSame(['net' => 249.00, 'vat' => 37.35, 'gross' => 286.35], VatService::split(286.35));
        // Rounding half-up to 2 decimals.
        $this->assertEquals(33.62, VatService::vatOnNet(224.10));
    }

    public function test_driver_reference_format(): void
    {
        $this->assertMatchesRegularExpression('/^PAY-MADA-[A-Z0-9]{8}$/', (new MadaDriver)->charge(100, [])['reference']);
        $this->assertMatchesRegularExpression('/^PAY-APPLEPAY-[A-Z0-9]{8}$/', (new ApplePayDriver)->charge(100, [])['reference']);
        $this->assertMatchesRegularExpression('/^PAY-CASH-[A-Z0-9]{8}$/', (new CashDriver)->charge(100, [])['reference']);

        // References are random, not repeated.
        $refs = [];
        for ($i = 0; $i < 20; $i++) {
            $refs[] = (new MadaDriver)->charge(100, [])['reference'];
        }
        $this->assertSame(20, count(array_unique($refs)));
    }

    public function test_payment_service_resolves_drivers(): void
    {
        $service = new PaymentService;

        $this->assertInstanceOf(MadaDriver::class, $service->driver('mada'));
        $this->assertInstanceOf(ApplePayDriver::class, $service->driver('apple_pay'));
        $this->assertInstanceOf(CashDriver::class, $service->driver('cash'));

        $this->expectException(InvalidArgumentException::class);
        $service->driver('bitcoin');
    }

    public function test_pay_records_success_payment(): void
    {
        $enrollment = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->paidCourse->id,
            'status' => 'active',
            'net_amount' => 249.00,
            'discount' => 0,
            'vat_amount' => 37.35,
            'total_amount' => 286.35,
            'enrolled_at' => now(),
        ]);

        $payment = (new PaymentService)->pay($enrollment, 'mada');

        $this->assertSame('success', $payment->status);
        $this->assertSame('mada', $payment->method);
        $this->assertEquals(286.35, (float) $payment->amount);
        $this->assertMatchesRegularExpression('/^PAY-MADA-[A-Z0-9]{8}$/', $payment->reference);
    }

    public function test_pay_records_cash_as_pending(): void
    {
        $enrollment = Enrollment::create([
            'user_id' => $this->student->id,
            'course_id' => $this->paidCourse->id,
            'status' => 'active',
            'net_amount' => 249.00,
            'discount' => 0,
            'vat_amount' => 37.35,
            'total_amount' => 286.35,
            'enrolled_at' => now(),
        ]);

        $payment = (new PaymentService)->pay($enrollment, 'cash');

        $this->assertSame('pending', $payment->status);
        $this->assertMatchesRegularExpression('/^PAY-CASH-[A-Z0-9]{8}$/', $payment->reference);
    }
}
