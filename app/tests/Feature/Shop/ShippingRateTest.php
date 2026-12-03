<?php

namespace Tests\Feature\Shop;

use App\Services\Shipping\DhlShippingProvider;
use App\Services\Shipping\FedExShippingProvider;
use App\Services\Shipping\FlatRateShippingProvider;
use App\Services\Shipping\ShippingNotAvailableException;
use App\Services\Shipping\ShippingRateProvider;
use App\Services\Shipping\ShippingUnavailableException;
use Tests\TestCase;

class ShippingRateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.shipping.zones' => [
            'indonesia' => ['label' => 'Indonesia', 'countries' => ['ID'], 'rates' => [['max_kg' => 0.5, 'rate_idr' => 20000], ['max_kg' => 5, 'rate_idr' => 60000]]],
            'world' => ['label' => 'Internasional', 'countries' => ['*'], 'rates' => [['max_kg' => 2, 'rate_idr' => 450000]]],
        ]]);
    }

    private function provider(): ShippingRateProvider
    {
        return app(ShippingRateProvider::class);
    }

    public function test_rate_is_picked_from_the_zone_weight_table(): void
    {
        $this->assertSame(20000, $this->provider()->quote('ID', 0.5)->costIdr);
        $this->assertSame(60000, $this->provider()->quote('ID', 0.501)->costIdr);
        $this->assertSame(450000, $this->provider()->quote('US', 0.3)->costIdr);
    }

    public function test_weight_beyond_the_last_tier_is_refused(): void
    {
        $this->expectException(ShippingUnavailableException::class);

        $this->provider()->quote('ID', 5.1);
    }

    public function test_placeholder_label_stays_until_rates_come_from_the_courier(): void
    {
        $quote = $this->provider()->quote('ID', 1);
        $this->assertTrue($quote->placeholder);
        $this->assertStringContainsString('PLACEHOLDER', $quote->label);

        config(['shop.shipping.placeholder' => false]);
        $quote = $this->provider()->quote('ID', 1);
        $this->assertFalse($quote->placeholder);
        $this->assertSame('Indonesia', $quote->label);
    }

    public function test_provider_is_chosen_from_config_and_flat_is_the_default(): void
    {
        $this->assertInstanceOf(FlatRateShippingProvider::class, $this->provider());

        config(['shop.shipping.provider' => 'fedex']);
        $this->assertInstanceOf(FedExShippingProvider::class, $this->provider());

        config(['shop.shipping.provider' => 'dhl']);
        $this->assertInstanceOf(DhlShippingProvider::class, $this->provider());
    }

    public function test_unbuilt_providers_say_they_are_not_available_and_call_nothing(): void
    {
        foreach (['fedex', 'dhl'] as $name) {
            config(['shop.shipping.provider' => $name]);
            foreach ([
                fn () => $this->provider()->quote('SG', 1),
                fn () => $this->provider()->schedulePickup(now(), ['x']),
                fn () => $this->provider()->track('x'),
            ] as $call) {
                try {
                    $call();
                    $this->fail("$name seharusnya belum tersedia");
                } catch (ShippingNotAvailableException $e) {
                    $this->assertStringContainsString('belum tersedia', $e->getMessage());
                }
            }
        }
    }
}
