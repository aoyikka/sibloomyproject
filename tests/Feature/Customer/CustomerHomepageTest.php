<?php

namespace Tests\Feature\Customer;

use App\Models\Category;
use App\Models\Flower;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\ProductIngredient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerHomepageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_homepage_renders_active_catalog_content_and_hides_unavailable_records(): void
    {
        $category = Category::create([
            'name' => $this->uniqueTestValue('Fresh Flowers'),
            'slug' => str($this->uniqueTestValue('fresh-flowers'))->slug()->toString(),
            'description' => 'Fresh seasonal stems.',
        ]);
        $flower = Flower::create([
            'category_id' => $category->id,
            'name' => $this->uniqueTestValue('Garden Rose'),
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
            'name' => $this->uniqueTestValue('Anniversary'),
            'slug' => str($this->uniqueTestValue('anniversary'))->slug()->toString(),
            'is_active' => true,
        ]);
        $occasion->products()->attach($product);

        $inactiveProduct = $this->product('Unavailable Bouquet', false, 'white');
        $hiddenOccasion = Occasion::create([
            'name' => $this->uniqueTestValue('Unlisted Occasion'),
            'slug' => str($this->uniqueTestValue('unlisted-occasion'))->slug()->toString(),
            'is_active' => true,
        ]);
        $hiddenOccasion->products()->attach($inactiveProduct);

        $this->get(route('customer.home'))
            ->assertOk()
            ->assertSee('Bloom Your')
            ->assertSee($category->name)
            ->assertSee($occasion->name)
            ->assertSee($product->name)
            ->assertSee('Shop Now')
            ->assertSee('Create Your Bouquet')
            ->assertDontSee($inactiveProduct->name)
            ->assertDontSee($hiddenOccasion->name);
    }

    public function test_customer_navigation_filters_and_placeholder_pages_are_available(): void
    {
        $category = Category::create([
            'name' => $this->uniqueTestValue('Fresh Flowers'),
            'slug' => str($this->uniqueTestValue('fresh-flowers'))->slug()->toString(),
        ]);
        $flower = Flower::create([
            'category_id' => $category->id,
            'name' => $this->uniqueTestValue('Garden Rose'),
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
            'name' => $this->uniqueTestValue('Anniversary'),
            'slug' => str($this->uniqueTestValue('anniversary'))->slug()->toString(),
            'is_active' => true,
        ]);
        $occasion->products()->attach($product);

        $this->get(route('customer.shop', ['occasion' => $occasion->slug]))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($occasion->name);
        $this->get(route('customer.shop', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee($product->name);
        $this->get(route('customer.shop', ['color' => 'pink']))
            ->assertOk()
            ->assertSee($product->name);

        $this->get(route('customer.products.show', $product))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($occasion->name)
            ->assertSee('Bouquet composition')
            ->assertSee('Garden Rose')
            ->assertSee('Add to Cart');
        $this->get(route('customer.diy'))->assertOk()->assertSee('Create Your Bouquet');
        $this->get(route('customer.track'))->assertOk()->assertSee('Track Your Order');
        $this->get(route('customer.about'))->assertOk()->assertSee('About SIBLOOMY');
        $this->get(route('customer.cart'))->assertOk()->assertSee('Your Cart');
        $this->get('/admin/orders')->assertRedirect(route('login'));
    }

    private function product(string $name, bool $isActive, string $color): Product
    {
        return Product::create([
            'name' => $this->uniqueTestValue($name),
            'description' => 'A bouquet for a thoughtful moment.',
            'price' => 45000,
            'is_active' => $isActive,
            'primary_color' => $color,
            'secondary_colors' => [],
        ]);
    }

    private function uniqueTestValue(string $prefix): string
    {
        return $prefix.'-'.Str::uuid();
    }
}
