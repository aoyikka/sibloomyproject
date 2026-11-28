<?php

namespace Tests\Feature\Customer;

use App\Models\Category;
use App\Models\Flower;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\ProductIngredient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerHomepageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_homepage_renders_active_catalog_content_and_hides_unavailable_records(): void
    {
        $category = Category::create([
            'name' => 'Fresh Flowers',
            'slug' => 'fresh-flowers',
            'description' => 'Fresh seasonal stems.',
        ]);
        $flower = Flower::create([
            'category_id' => $category->id,
            'name' => 'Garden Rose',
            'price_per_stem' => 12000,
            'stock' => 40,
            'is_active' => true,
        ]);
        $product = $this->product('Blush Garden Bouquet', true, 'pink');
        ProductIngredient::create([
            'product_id' => $product->id,
            'flower_id' => $flower->id,
            'stems_required' => 5,
        ]);
        $occasion = Occasion::create([
            'name' => 'Anniversary',
            'slug' => 'anniversary',
            'is_active' => true,
        ]);
        $occasion->products()->attach($product);

        $inactiveProduct = $this->product('Unavailable Bouquet', false, 'white');
        $hiddenOccasion = Occasion::create([
            'name' => 'Unlisted Occasion',
            'slug' => 'unlisted-occasion',
            'is_active' => true,
        ]);
        $hiddenOccasion->products()->attach($inactiveProduct);

        $this->get(route('customer.home'))
            ->assertOk()
            ->assertSee('Bloom Your')
            ->assertSee('Fresh Flowers')
            ->assertSee('Anniversary')
            ->assertSee('Blush Garden Bouquet')
            ->assertSee('Shop Now')
            ->assertSee('Create Your Bouquet')
            ->assertDontSee('Unavailable Bouquet')
            ->assertDontSee('Unlisted Occasion');
    }

    public function test_customer_navigation_filters_and_placeholder_pages_are_available(): void
    {
        $category = Category::create([
            'name' => 'Fresh Flowers',
            'slug' => 'fresh-flowers',
        ]);
        $flower = Flower::create([
            'category_id' => $category->id,
            'name' => 'Garden Rose',
            'price_per_stem' => 12000,
            'stock' => 40,
            'is_active' => true,
        ]);
        $product = $this->product('Blush Garden Bouquet', true, 'pink');
        ProductIngredient::create([
            'product_id' => $product->id,
            'flower_id' => $flower->id,
            'stems_required' => 5,
        ]);
        $occasion = Occasion::create([
            'name' => 'Anniversary',
            'slug' => 'anniversary',
            'is_active' => true,
        ]);
        $occasion->products()->attach($product);

        $this->get(route('customer.shop', ['occasion' => $occasion->slug]))
            ->assertOk()
            ->assertSee('Shop Anniversary')
            ->assertSee('Browsing by occasion:');
        $this->get(route('customer.shop', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('Shop Fresh Flowers');
        $this->get(route('customer.shop', ['color' => 'pink']))
            ->assertOk()
            ->assertSee('Shop Pink');

        $this->get(route('customer.products.show', $product))
            ->assertOk()
            ->assertSee('Blush Garden Bouquet')
            ->assertSee('Anniversary')
            ->assertSee('Online ordering is coming soon');
        $this->get(route('customer.diy'))->assertOk()->assertSee('Create Your Bouquet');
        $this->get(route('customer.track'))->assertOk()->assertSee('Track Your Order');
        $this->get(route('customer.about'))->assertOk()->assertSee('About SIBLOOMY');
        $this->get(route('customer.cart'))->assertOk()->assertSee('Your Cart');
        $this->get('/admin/orders')->assertRedirect(route('login'));
    }

    private function product(string $name, bool $isActive, string $color): Product
    {
        return Product::create([
            'name' => $name,
            'description' => 'A bouquet for a thoughtful moment.',
            'price' => 45000,
            'is_active' => $isActive,
            'primary_color' => $color,
            'secondary_colors' => [],
        ]);
    }
}
