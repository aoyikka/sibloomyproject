<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->whereHas('flowers', fn (Builder $flowers) => $flowers
                ->active()
                ->whereHas('productIngredients.product', fn (Builder $products) => $products->active()))
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description']);

        $occasions = Occasion::active()
            ->whereHas('products', fn (Builder $products) => $products->active())
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'image']);

        $products = Product::active()
            ->with(['occasions' => fn (BelongsToMany $occasions) => $occasions->active()->select('occasions.id', 'name', 'slug')])
            ->orderByDesc('created_at')
            ->take(6)
            ->get(['id', 'name', 'description', 'price', 'image', 'primary_color']);

        return view('customer.home', compact('categories', 'occasions', 'products'));
    }
}
