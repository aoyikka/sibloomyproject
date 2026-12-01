<?php

namespace App\Services\Customer;

use App\Models\DiyAdditionalPricingTier;
use Illuminate\Database\Eloquent\Collection;

class DiyAdditionalPricingService
{
    public function tiers(): Collection
    {
        return DiyAdditionalPricingTier::query()
            ->orderBy('maximum_stem_count')
            ->get();
    }

    public function tierForStemCount(int $stemCount): ?DiyAdditionalPricingTier
    {
        if ($stemCount < 1) {
            return null;
        }

        return DiyAdditionalPricingTier::query()
            ->where('maximum_stem_count', '>=', $stemCount)
            ->orderBy('maximum_stem_count')
            ->first();
    }

    public function feeCentsForStemCount(int $stemCount): ?int
    {
        $tier = $this->tierForStemCount($stemCount);

        return $tier === null ? null : $this->feeToCents($tier->additional_fee);
    }

    public function builderTiers(): array
    {
        return $this->tiers()
            ->map(fn (DiyAdditionalPricingTier $tier): array => [
                'maximumStemCount' => $tier->maximum_stem_count,
                'feeCents' => $this->feeToCents($tier->additional_fee),
            ])
            ->all();
    }

    private function feeToCents(string|int|float $fee): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $fee, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
