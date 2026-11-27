<?php

namespace App\Modules\GoldPrice\Providers;

use App\Modules\GoldPrice\Contracts\GoldPriceProvider;
use App\Modules\GoldPrice\DTOs\GoldPriceData;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class MockGoldPriceProvider implements GoldPriceProvider
{
    private const SCALE = 8;

    public function __construct(
        private readonly string $basePrice = '2650.75',
        private readonly string $step = '1.50',
        private readonly string $currency = 'USD',
        private readonly string $unit = 'troy_ounce',
    ) {
        if (! is_numeric($this->basePrice) || (float) $this->basePrice <= 0) {
            throw new InvalidArgumentException('Mock base price must be positive.');
        }

        if (! is_numeric($this->step) || (float) $this->step <= 0) {
            throw new InvalidArgumentException('Mock step must be positive.');
        }
    }

    public function getCurrentPrice(?string $previousPrice = null): GoldPriceData
    {
        $origin = $previousPrice ?? $this->basePrice;

        return new GoldPriceData(
            price: $this->walk($origin),
            currency: $this->currency,
            unit: $this->unit,
            fetchedAt: CarbonImmutable::now(),
        );
    }

    private function walk(string $origin): string
    {
        $originMinor = $this->toMinor($origin);
        $stepMinor = max(1, $this->toMinor($this->step));

        $delta = random_int(1, $stepMinor) * (random_int(0, 1) === 0 ? -1 : 1);
        $next = max(1, $originMinor + $delta);

        return $this->fromMinor($next);
    }

    private function toMinor(string $amount): int
    {
        if (! preg_match('/^\d+(\.\d+)?$/', $amount)) {
            throw new InvalidArgumentException('Price must be a positive decimal string.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $fraction = substr(str_pad($fraction, self::SCALE, '0'), 0, self::SCALE);

        return ((int) $whole * (10 ** self::SCALE)) + (int) $fraction;
    }

    private function fromMinor(int $minor): string
    {
        $factor = 10 ** self::SCALE;
        $whole = intdiv($minor, $factor);
        $fraction = rtrim(
            str_pad((string) ($minor % $factor), self::SCALE, '0', STR_PAD_LEFT),
            '0',
        );

        return $fraction === '' ? (string) $whole : $whole.'.'.$fraction;
    }
}
