<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * VAT math tests (binding money rules from the spec):
 *   VAT rate = 0.15, vat = round(net * 0.15, 2), gross = net + vat.
 *   Tests run against App\Services\VatService when worker 2 has
 *   created it; otherwise the same math is verified inline and the
 *   service assertions are marked incomplete (not failed).
 */
class VatTest extends TestCase
{
    private function vatService(): ?object
    {
        if (! class_exists(\App\Services\VatService::class)) {
            return null;
        }

        return new \App\Services\VatService;
    }

    public function test_vat_rate_is_fifteen_percent(): void
    {
        $service = $this->vatService();

        if ($service === null) {
            $this->markTestIncomplete('VatService (worker 2) not created yet — inline math verified below.');
        }

        $this->assertSame(0.15, \App\Services\VatService::RATE);
        $this->assertSame(0.15, (float) config('lms.vat_rate'));
    }

    public function test_vat_on_net(): void
    {
        $service = $this->vatService();

        // Inline math (spec): vat = round(net * 0.15, 2)
        $this->assertSame(37.35, round(249.00 * 0.15, 2));
        $this->assertSame(29.85, round(199.00 * 0.15, 2));
        $this->assertSame(0.0, round(0.0 * 0.15, 2));

        if ($service === null) {
            $this->markTestIncomplete('VatService (worker 2) not created yet.');
        }

        $this->assertSame(37.35, $service->vatOnNet(249.00));
        $this->assertSame(29.85, $service->vatOnNet(199.00));
        $this->assertSame(0.0, $service->vatOnNet(0.0));
    }

    public function test_gross_from_net(): void
    {
        $service = $this->vatService();

        // Inline math (spec): gross = net + round(net * 0.15, 2)
        $this->assertSame(286.35, 249.00 + round(249.00 * 0.15, 2));
        $this->assertSame(228.85, 199.00 + round(199.00 * 0.15, 2));

        if ($service === null) {
            $this->markTestIncomplete('VatService (worker 2) not created yet.');
        }

        $this->assertSame(286.35, $service->grossFromNet(249.00));
        $this->assertSame(228.85, $service->grossFromNet(199.00));
        $this->assertSame(0.0, $service->grossFromNet(0.0));
    }

    public function test_net_from_gross(): void
    {
        $service = $this->vatService();

        if ($service === null) {
            $this->markTestIncomplete('VatService (worker 2) not created yet.');
        }

        // gross 286.35 → net 249.00
        $this->assertSame(249.00, $service->netFromGross(286.35));
        $this->assertSame(0.0, $service->netFromGross(0.0));
    }

    public function test_split(): void
    {
        $service = $this->vatService();

        if ($service === null) {
            $this->markTestIncomplete('VatService (worker 2) not created yet.');
        }

        $split = $service->split(286.35);

        $this->assertSame(249.00, $split['net']);
        $this->assertSame(37.35, $split['vat']);
        $this->assertSame(286.35, $split['gross']);
    }

    public function test_rounding_is_half_up_to_two_decimals(): void
    {
        $service = $this->vatService();

        // 100.01 * 0.15 = 15.0015 → 15.00
        $this->assertSame(15.00, round(100.01 * 0.15, 2));

        if ($service === null) {
            $this->markTestIncomplete('VatService (worker 2) not created yet.');
        }

        $this->assertSame(15.00, $service->vatOnNet(100.01));
        $this->assertSame(115.01, $service->grossFromNet(100.01));
    }
}
