<?php

namespace App\Modules\GoldPrice\Tests\Unit;

use App\Modules\GoldPrice\DTOs\GoldPriceData;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class GoldPriceDataTest extends TestCase
{
    public function test_it_creates_gold_price_data(): void
    {
        $fetchedAt = CarbonImmutable::parse('2026-11-24 10:00:00');

        $data = new GoldPriceData(
            price: '2650.75',
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: $fetchedAt,
        );

        $this->assertSame('2650.75', $data->price);
        $this->assertSame('USD', $data->currency);
        $this->assertSame('troy_ounce', $data->unit);
        $this->assertSame($fetchedAt, $data->fetchedAt);
    }

    public function test_it_rejects_zero_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GoldPriceData(
            price: '0',
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: CarbonImmutable::now(),
        );
    }

    public function test_it_rejects_negative_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GoldPriceData(
            price: '-100',
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: CarbonImmutable::now(),
        );
    }

    public function test_it_rejects_non_numeric_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new GoldPriceData(
            price: 'invalid',
            currency: 'USD',
            unit: 'troy_ounce',
            fetchedAt: CarbonImmutable::now(),
        );
    }
}
