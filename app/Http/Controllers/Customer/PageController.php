<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function shop(Request $request): View
    {
        $filterType = null;
        $filterName = null;
        $occasionSlug = $request->query('occasion');
        $categorySlug = $request->query('category');
        $color = $request->query('color');

        if (is_string($occasionSlug) && $occasionSlug !== '') {
            $occasion = Occasion::active()
                ->whereHas('products', fn (Builder $products) => $products->active())
                ->where('slug', $occasionSlug)
                ->first();

            if ($occasion !== null) {
                $filterType = 'Occasion';
                $filterName = $occasion->name;
            }
        } elseif (is_string($categorySlug) && $categorySlug !== '') {
            $category = Category::query()
                ->whereHas('flowers', fn (Builder $flowers) => $flowers
                    ->active()
                    ->whereHas('productIngredients.product', fn (Builder $products) => $products->active()))
                ->where('slug', $categorySlug)
                ->first();

            if ($category !== null) {
                $filterType = 'Flower category';
                $filterName = $category->name;
            }
        } elseif (is_string($color) && isset(Product::COLORS[$color])) {
            $colorExists = Product::active()
                ->where(function (Builder $products) use ($color): void {
                    $products->where('primary_color', $color)
                        ->orWhereJsonContains('secondary_colors', $color);
                })
                ->exists();

            if ($colorExists) {
                $filterType = 'Color';
                $filterName = Product::COLORS[$color];
            }
        }

        return view('customer.shop-placeholder', compact('filterType', 'filterName'));
    }

    public function showProduct(Product $product): View
    {
        abort_unless($product->is_active, 404);
        $product->load(['occasions' => fn (BelongsToMany $occasions) => $occasions->active()]);

        return view('customer.product-placeholder', compact('product'));
    }

    public function diy(): View
    {
        return $this->placeholder(
            'Create Your Bouquet',
            'Your flowers, your way.',
            'Our bouquet builder is being prepared. Soon you’ll be able to bring your own color palette and flower choices together.',
            'Explore ready-made bouquets',
            'customer.shop',
        );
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

    public function cart(): View
    {
        return $this->placeholder(
            'Your Cart',
            'A lovely arrangement starts here.',
            'Your cart will be ready when bouquet ordering is introduced.',
            'Continue exploring',
            'customer.shop',
        );
    }

    private function placeholder(string $title, string $eyebrow, string $message, string $actionLabel, string $actionRoute): View
    {
        return view('customer.placeholder', compact('title', 'eyebrow', 'message', 'actionLabel', 'actionRoute'));
    }
}
