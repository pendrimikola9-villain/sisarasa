<?php

namespace Tests\Unit;

use App\Models\FoodItem;
use App\Services\DiscountService;
use Carbon\Carbon;
use Tests\TestCase;

class DiscountServiceTest extends TestCase
{
    private DiscountService $service;
    private Carbon $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DiscountService();
        $this->now = Carbon::create(2026, 12, 25, 18, 0, 0, DiscountService::TIMEZONE);
    }

    public function test_daily_item_more_than_4_hours_has_normal_price(): void
    {
        $item = $this->makeItem(minutesLeft: 300);

        $this->assertSame(10000, $this->service->calculatePrice($item, $this->now));
        $this->assertSame(0, $this->service->effectiveDiscountPercent($item, $this->now));
        $this->assertSame('safe', $this->service->urgencyLevel($item, $this->now));
    }

    public function test_daily_item_between_2_and_4_hours_gets_20_percent_discount(): void
    {
        $item = $this->makeItem(minutesLeft: 180);

        $this->assertSame(8000, $this->service->calculatePrice($item, $this->now));
        $this->assertSame(20, $this->service->effectiveDiscountPercent($item, $this->now));
        $this->assertSame('warning', $this->service->urgencyLevel($item, $this->now));
    }

    public function test_daily_item_between_1_and_2_hours_gets_40_percent_discount(): void
    {
        $item = $this->makeItem(minutesLeft: 90);

        $this->assertSame(6000, $this->service->calculatePrice($item, $this->now));
        $this->assertSame(40, $this->service->effectiveDiscountPercent($item, $this->now));
        $this->assertSame('critical', $this->service->urgencyLevel($item, $this->now));
    }

    public function test_daily_item_is_clamped_by_floor_price(): void
    {
        $item = $this->makeItem(minutesLeft: 30, originalPrice: 10000, floorPrice: 5000);

        // Diskon aturan 60% = Rp4.000, tapi wajib tertahan floor_price Rp5.000
        $this->assertSame(5000, $this->service->calculatePrice($item, $this->now));
        $this->assertSame(50, $this->service->effectiveDiscountPercent($item, $this->now));
        $this->assertSame('critical', $this->service->urgencyLevel($item, $this->now));
    }

    public function test_durable_item_never_gets_automatic_discount(): void
    {
        $item = $this->makeItem(minutesLeft: 30, originalPrice: 25000, floorPrice: 15000, itemType: 'durable');

        $this->assertSame(25000, $this->service->calculatePrice($item, $this->now));
        $this->assertSame(0, $this->service->discountPercent($item, $this->now));
    }

    public function test_donation_item_is_always_free(): void
    {
        $item = $this->makeItem(minutesLeft: 180, originalPrice: 12000, floorPrice: 6000, isDonation: true);

        $this->assertSame(0, $this->service->calculatePrice($item, $this->now));
        $this->assertSame(100, $this->service->effectiveDiscountPercent($item, $this->now));
    }

    public function test_past_expires_at_is_marked_expired(): void
    {
        $item = $this->makeItem(minutesLeft: -5);

        $this->assertTrue($this->service->isExpired($item, $this->now));
        $this->assertSame(0, $this->service->remainingMinutes($item, $this->now));
        $this->assertSame('expired', $this->service->urgencyLevel($item, $this->now));
    }

    private function makeItem(
        int $minutesLeft,
        int $originalPrice = 10000,
        int $floorPrice = 5000,
        string $itemType = 'daily',
        bool $isDonation = false,
    ): FoodItem {
        return new FoodItem([
            'name' => 'Roti Uji SisaRasa',
            'item_type' => $itemType,
            'stock' => 5,
            'weight_grams' => 250,
            'original_price' => $originalPrice,
            'floor_price' => $floorPrice,
            'current_price' => $originalPrice,
            'is_donation' => $isDonation,
            'is_mystery' => false,
            'expires_at' => $this->now->copy()->addMinutes($minutesLeft),
            'status' => 'available',
        ]);
    }
}