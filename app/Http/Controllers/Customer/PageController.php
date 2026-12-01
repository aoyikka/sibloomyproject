<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Flower;
use App\Models\Occasion;
use App\Models\Product;
use App\Services\Customer\CustomerCartService;
use App\Services\Customer\DiyAdditionalPricingService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function shop(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'occasion' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'in:'.implode(',', array_keys(Product::COLORS))],
        ]);
        $search = trim($filters['search'] ?? '');
        $categories = $this->availableCategories();
        $occasions = Occasion::active()
            ->whereHas('products', fn (Builder $products) => $products->active())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
        $availableColorKeys = Product::active()
            ->get(['primary_color', 'secondary_colors'])
            ->flatMap(fn (Product $product) => array_merge(
                $product->primary_color === null ? [] : [$product->primary_color],
                $product->secondary_colors ?? [],
            ))
            ->unique()
            ->all();
        $colors = collect(Product::COLORS)
            ->filter(fn ($label, $color) => in_array($color, $availableColorKeys, true));

        $products = Product::active()
            ->with([
                'ingredients.flower.category',
                'occasions' => fn (BelongsToMany $occasions) => $occasions
                    ->active()
                    ->select('occasions.id', 'name', 'slug'),
            ])
            ->when($search !== '', fn (Builder $products) => $products->where('name', 'like', '%'.$search.'%'))
            ->when($filters['category'] ?? null, fn (Builder $products, string $slug) => $products
                ->whereHas('ingredients.flower.category', fn (Builder $category) => $category->where('slug', $slug)))
            ->when($filters['occasion'] ?? null, fn (Builder $products, string $slug) => $products
                ->whereHas('occasions', fn (Builder $occasion) => $occasion
                    ->active()
                    ->where('slug', $slug)))
            ->when($filters['color'] ?? null, fn (Builder $products, string $color) => $products
                ->where(function (Builder $products) use ($color): void {
                    $products->where('primary_color', $color)
                        ->orWhereJsonContains('secondary_colors', $color);
                }))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $flowers = Flower::query()
            ->active()
            ->with('category:id,name,slug')
            ->when($search !== '', fn (Builder $flowers) => $flowers->where('name', 'like', '%'.$search.'%'))
            ->when($filters['category'] ?? null, fn (Builder $flowers, string $slug) => $flowers
                ->whereHas('category', fn (Builder $category) => $category->where('slug', $slug)))
            ->orderBy('name')
            ->paginate(12, ['*'], 'flower_page')
            ->withQueryString();

        return view('customer.shop', compact('products', 'flowers', 'categories', 'occasions', 'colors', 'search', 'filters'));
    }

    public function showProduct(Product $product): View
    {
        abort_unless($product->is_active, 404);
        $product->load([
            'ingredients.flower.category',
            'occasions' => fn (BelongsToMany $occasions) => $occasions->active(),
        ]);

        return view('customer.product', compact('product'));
    }

    public function diy(
        Request $request,
        CustomerCartService $cart,
        DiyAdditionalPricingService $diyPricing,
    ): View
    {
        $flowers = Flower::query()
            ->active()
            ->with('category:id,name')
            ->orderBy('name')
            ->get();

        $builderFlowers = $flowers->map(fn (Flower $flower): array => [
            'id' => $flower->id,
            'name' => $flower->name,
            'category' => $flower->category?->name ?? 'Flowers',
            'image' => $flower->image ? asset('storage/'.$flower->image) : asset('images/customer/flower-placeholder.svg'),
            'pricePerStemCents' => (int) round((float) $flower->price_per_stem * 100),
        ])->values();

        $editingItemKey = $request->query('edit');
        $initialSelections = [];
        $initialNote = '';

        if ($editingItemKey !== null) {
            abort_unless(is_string($editingItemKey), 404);

            $item = $cart->storedItems()[$editingItemKey] ?? null;
            abort_unless(is_array($item) && ($item['type'] ?? null) === 'diy', 404);

            $storedFlowers = is_array($item['flowers'] ?? null) ? $item['flowers'] : [];
            $initialSelections = collect($storedFlowers)
                ->map(fn ($quantity, $flowerId): array => [
                    'flower_id' => (int) $flowerId,
                    'quantity' => (int) $quantity,
                ])
                ->values()
                ->all();
            $initialNote = is_string($item['note'] ?? null) ? $item['note'] : '';
        }

        return view('customer.diy', compact(
            'flowers',
            'builderFlowers',
            'editingItemKey',
            'initialSelections',
            'initialNote',
        ))->with('pricingTiers', $diyPricing->builderTiers());
    }

    public function track(): View
    {
        return $this->placeholder(
            'Track Your Order',
            'A little peace of mind, on its way.',
            'Order tracking will be available here in a future SIBLOOMY update.',
            'Back to home',
            'customer.home',
        );
    }

    public function about(): View
    {
        return $this->placeholder(
            'About SIBLOOMY',
            'Bloom Your Moments.',
            'We believe flowers have a lovely way of making meaningful moments feel even more personal. SIBLOOMY brings thoughtfully chosen bouquets and the joy of creating your own arrangement together.',
            'Explore the collection',
            'customer.shop',
        );
    }

    private function placeholder(string $title, string $eyebrow, string $message, string $actionLabel, string $actionRoute): View
    {
        return view('customer.placeholder', compact('title', 'eyebrow', 'message', 'actionLabel', 'actionRoute'));
    }

    private function availableCategories()
    {
        return Category::query()
            ->whereHas('flowers', fn (Builder $flowers) => $flowers
                ->active())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }
}
