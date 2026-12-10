<?php

namespace App\Services\Customer;

use App\Models\Product;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BouquetRecommendationService
{
    private const WEIGHTS = [
        'price' => 0.30,
        'occasion' => 0.20,
        'color' => 0.25,
        'flower_type' => 0.25,
    ];

    public function recommend(
        string $budget,
        string $occasionSlug,
        string $preferredColor,
        string $preferredFlowerType,
    ): Collection {
        $products = Product::active()
            ->where('price', '>', 0)
            ->where('price', '<=', $budget)
            ->with([
                'occasions' => fn (BelongsToMany $occasions) => $occasions
                    ->active()
                    ->select('occasions.id', 'name', 'slug'),
                'ingredients.flower.category:id,name',
            ])
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $product): bool => $this->hasValidComposition($product))
            ->values();

        if ($products->isEmpty()) {
            return collect();
        }

        $normalizedPreferredFlowerType = Str::lower(trim($preferredFlowerType));
        $matrix = $products->map(function (Product $product) use (
            $occasionSlug,
            $preferredColor,
            $normalizedPreferredFlowerType,
        ): array {
            $dominantTypes = $this->dominantFlowerTypes($product);
            $secondaryColors = $product->secondary_colors ?? [];

            return [
                'product' => $product,
                'price' => (float) $product->price,
                'occasion_score' => $product->occasions->contains(
                    fn ($occasion): bool => $occasion->slug === $occasionSlug,
                ) ? 5 : 1,
                'color_score' => $product->primary_color === $preferredColor
                    ? 5
                    : (in_array($preferredColor, $secondaryColors, true) ? 4 : 1),
                'flower_type_score' => in_array($normalizedPreferredFlowerType, $dominantTypes, true) ? 5 : 1,
                'dominant_types' => $dominantTypes,
            ];
        });

        $minimumPrice = $matrix->min('price');
        $maximumOccasionScore = max(1, $matrix->max('occasion_score'));
        $maximumColorScore = max(1, $matrix->max('color_score'));
        $maximumFlowerTypeScore = max(1, $matrix->max('flower_type_score'));

        $ranked = $matrix->map(function (array $alternative) use (
            $minimumPrice,
            $maximumOccasionScore,
            $maximumColorScore,
            $maximumFlowerTypeScore,
        ): array {
            $price = $alternative['price'];
            $normalized = [
                'price' => $minimumPrice / $price,
                'occasion' => $alternative['occasion_score'] / $maximumOccasionScore,
                'color' => $alternative['color_score'] / $maximumColorScore,
                'flower_type' => $alternative['flower_type_score'] / $maximumFlowerTypeScore,
            ];
            $alternative['score'] = array_sum(array_map(
                fn (string $criterion, float $weight): float => $weight * $normalized[$criterion],
                array_keys(self::WEIGHTS),
                array_values(self::WEIGHTS),
            ));

            return $alternative;
        })->all();

        usort($ranked, static function (array $left, array $right): int {
            $scoreOrder = $right['score'] <=> $left['score'];
            if ($scoreOrder !== 0) {
                return $scoreOrder;
            }

            $priceOrder = $left['price'] <=> $right['price'];
            if ($priceOrder !== 0) {
                return $priceOrder;
            }

            $nameOrder = strcasecmp($left['product']->name, $right['product']->name);

            return $nameOrder !== 0
                ? $nameOrder
                : ($left['product']->getKey() <=> $right['product']->getKey());
        });

        return collect($ranked)
            ->values()
            ->map(fn (array $alternative, int $index): array => $alternative + ['rank' => $index + 1]);
    }

    private function hasValidComposition(Product $product): bool
    {
        if ($product->ingredients->isEmpty()) {
            return false;
        }

        foreach ($product->ingredients as $ingredient) {
            if (
                ! $ingredient->flower
                || ! $ingredient->flower->is_active
                || $ingredient->stems_required < 1
            ) {
                return false;
            }
        }

        return true;
    }

    private function dominantFlowerTypes(Product $product): array
    {
        $totals = [];

        foreach ($product->ingredients as $ingredient) {
            $categoryName = $ingredient->flower?->category?->name;
            if (! is_string($categoryName) || trim($categoryName) === '') {
                continue;
            }

            $type = Str::lower(trim($categoryName));
            $totals[$type] = ($totals[$type] ?? 0) + $ingredient->stems_required;
        }

        if ($totals === []) {
            return [];
        }

        $maximumStems = max($totals);

        return array_keys(array_filter($totals, fn (int $stems): bool => $stems === $maximumStems));
    }
}
