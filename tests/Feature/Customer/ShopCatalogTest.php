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

class ShopCatalogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_shop_lists_active_products_and_hides_inactive_products(): void
    {
        $activeProduct = $this->product('Blush Garden Bouquet');
        $inactiveProduct = $this->product('Inactive Bouquet', false);

        $this->get(route('customer.shop'))
            ->assertOk()
            ->assertSee($activeProduct->name)
            ->assertDontSee($inactiveProduct->name)
            ->assertSee('Rp 45.000');
    }

    public function test_search_category_occasion_and_color_filters_combine(): void
    {
        [$freshCategory, $freshFlower] = $this->categoryWithFlower('Fresh Flowers', 'Garden Rose');
        [, $driedFlower] = $this->categoryWithFlower('Dried Flowers', 'Dried Rose');
        $search = $this->uniqueTestValue('Blush');
        $matching = $this->product($search.' Anniversary Bouquet');
        $matching->update(['secondary_colors' => ['white']]);
        $other = $this->product($search.' Birthday Bouquet');
        $wrongCategory = $this->product($search.' Dried Anniversary Bouquet');
        $this->ingredient($matching, $freshFlower);
        $this->ingredient($other, $freshFlower);
        $this->ingredient($wrongCategory, $driedFlower);

        $anniversary = Occasion::create([
            'name' => $this->uniqueTestValue('Anniversary'),
            'slug' => $this->uniqueTestValue('anniversary'),
            'is_active' => true,
        ]);
        $birthday = Occasion::create([
            'name' => $this->uniqueTestValue('Birthday'),
            'slug' => $this->uniqueTestValue('birthday'),
            'is_active' => true,
        ]);
        $anniversary->products()->attach([$matching->id, $wrongCategory->id]);
        $birthday->products()->attach($other->id);

        $this->get(route('customer.shop', [
            'search' => $search,
            'category' => $freshCategory->slug,
            'occasion' => $anniversary->slug,
            'color' => 'pink',
        ]))
            ->assertOk()
            ->assertSee($matching->name)
            ->assertDontSee($other->name)
            ->assertDontSee($wrongCategory->name);

        $this->get(route('customer.shop', ['color' => 'white']))
            ->assertOk()
            ->assertSee($matching->name)
            ->assertDontSee($other->name);
    }

    public function test_shop_paginates_products_and_preserves_filters_in_pagination_links(): void
    {
        $search = $this->uniqueTestValue('Catalog');
        for ($number = 1; $number <= 13; $number++) {
            $this->product(sprintf('%s Bouquet %02d', $search, $number));
        }

        $this->get(route('customer.shop', ['search' => $search]))
            ->assertOk()
            ->assertSee(sprintf('%s Bouquet 01', $search))
            ->assertDontSee(sprintf('%s Bouquet 13', $search))
            ->assertSee('page=2');

        $this->get(route('customer.shop', ['search' => $search, 'page' => 2]))
            ->assertOk()
            ->assertSee(sprintf('%s Bouquet 13', $search))
            ->assertDontSee(sprintf('%s Bouquet 01', $search));
    }

    public function test_product_detail_displays_composition_categories_occasions_and_colors(): void
    {
        [$category, $flower] = $this->categoryWithFlower('Fresh Flowers', 'Garden Rose');
        [$secondCategory, $secondFlower] = $this->categoryWithFlower('Seasonal Flowers', 'Baby Breath');
        $product = $this->product('Blush Garden Bouquet');
        $product->update([
            'primary_color' => 'pink',
            'secondary_colors' => ['white', 'peach'],
        ]);
        $this->ingredient($product, $flower, 5);
        $this->ingredient($product, $secondFlower, 3);
        $occasion = Occasion::create([
            'name' => $this->uniqueTestValue('Anniversary'),
            'slug' => $this->uniqueTestValue('anniversary'),
            'is_active' => true,
        ]);
        $occasion->products()->attach($product);

        $this->get(route('customer.products.show', $product))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('A bouquet for a thoughtful moment.')
            ->assertSee($category->name)
            ->assertSee($secondCategory->name)
            ->assertSee($occasion->name)
            ->assertSee('Pink')
            ->assertSee('White')
            ->assertSee('Peach')
            ->assertSee('8 stems in each bouquet')
            ->assertSee('Garden Rose')
            ->assertSee('Baby Breath')
            ->assertSee('Add to Cart')
            ->assertSee('name="quantity"', false);
    }

    public function test_inactive_products_are_not_accessible_by_detail_url(): void
    {
        $product = $this->product('Unavailable Bouquet', false);

        $this->get(route('customer.products.show', $product))
            ->assertNotFound();
    }

    public function test_no_matching_products_shows_a_friendly_empty_state(): void
    {
        $this->get(route('customer.shop', ['search' => 'no-such-bouquet']))
            ->assertOk()
            ->assertSee('No bouquets found just yet.')
            ->assertSee('Try another search or clear a filter');
    }

    private function product(string $name, bool $isActive = true): Product
    {
        return Product::create([
            'name' => $this->uniqueTestValue($name),
            'description' => 'A bouquet for a thoughtful moment.',
            'price' => 45000,
            'is_active' => $isActive,
            'primary_color' => 'pink',
            'secondary_colors' => [],
        ]);
    }

    private function categoryWithFlower(string $categoryName, string $flowerName): array
    {
        $slug = str($this->uniqueTestValue($categoryName))->slug()->toString();
        $category = Category::create([
            'name' => $this->uniqueTestValue($categoryName),
            'slug' => $slug,
        ]);
        $flower = Flower::create([
            'category_id' => $category->id,
            'name' => $this->uniqueTestValue($flowerName),
            'price_per_stem' => 12000,
            'stock' => 40,
            'is_active' => true,
        ]);

        return [$category, $flower];
    }

    private function ingredient(Product $product, Flower $flower, int $stems = 5): void
    {
        ProductIngredient::create([
            'product_id' => $product->id,
            'flower_id' => $flower->id,
            'stems_required' => $stems,
        ]);
    }

    private function uniqueTestValue(string $prefix): string
    {
        return $prefix.'-'.Str::uuid();
    }
}
