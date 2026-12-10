<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use App\Services\Customer\BouquetRecommendationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BouquetRecommendationController extends Controller
{
    public function create(BouquetRecommendationService $recommendations): View
    {
        $flowerTypes = $this->activeFlowerTypes();

        return view('customer.bouquet-recommendation', [
            'occasions' => Occasion::active()->orderBy('name')->get(['name', 'slug']),
            'colors' => Product::COLORS,
            'flowerTypes' => $flowerTypes,
            'criteria' => [],
            'recommendations' => null,
        ]);
    }

    public function store(Request $request, BouquetRecommendationService $recommendations): View
    {
        $flowerTypes = $this->activeFlowerTypes();
        $validated = $request->validate([
            'budget' => ['required', 'numeric', 'min:0'],
            'occasion' => [
                'required',
                'string',
                'max:255',
                Rule::exists('occasions', 'slug')->where('is_active', true),
            ],
            'color' => ['required', 'string', Rule::in(array_keys(Product::COLORS))],
            'flower_type' => ['required', 'string', Rule::in($flowerTypes->pluck('slug')->all())],
        ]);
        $preferredFlowerType = $flowerTypes->firstWhere('slug', $validated['flower_type']);

        return view('customer.bouquet-recommendation', [
            'occasions' => Occasion::active()->orderBy('name')->get(['name', 'slug']),
            'colors' => Product::COLORS,
            'flowerTypes' => $flowerTypes,
            'criteria' => $validated,
            'recommendations' => $recommendations->recommend(
                (string) $validated['budget'],
                $validated['occasion'],
                $validated['color'],
                $preferredFlowerType->name,
            ),
        ]);
    }

    private function activeFlowerTypes(): Collection
    {
        return Category::query()
            ->whereHas('flowers', fn (Builder $flowers) => $flowers->active())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }
}
