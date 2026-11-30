<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use App\Services\Customer\CustomerCartService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.customer', function (ViewContract $view): void {
            $categories = Category::query()
                ->whereHas('flowers', fn (Builder $flowers) => $flowers
                    ->active()
                    ->whereHas('productIngredients.product', fn (Builder $products) => $products->active()))
                ->orderBy('name')
                ->get(['id', 'name', 'slug']);

            $occasions = Occasion::active()
                ->whereHas('products', fn (Builder $products) => $products->active())
                ->orderBy('name')
                ->get(['id', 'name', 'slug']);

            $activeColors = Product::active()
                ->get(['primary_color', 'secondary_colors'])
                ->flatMap(fn (Product $product) => array_merge(
                    $product->primary_color === null ? [] : [$product->primary_color],
                    $product->secondary_colors ?? [],
                ))
                ->unique()
                ->all();
            $colors = collect(Product::COLORS)
                ->filter(fn ($label, $color) => in_array($color, $activeColors, true));
            $cartItemCount = app(CustomerCartService::class)->itemCount();

            $view->with(compact('categories', 'occasions', 'colors', 'cartItemCount'));
        });
    }
}
