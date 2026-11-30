<?php

namespace Tests\Feature\Customer;

use App\Models\Category;
use App\Models\Flower;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class DiyBouquetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_diy_bouquet_page_loads_and_displays_available_flower_details(): void
    {
        $category = $this->category('Seasonal Stems');
        $flower = $this->flower($category, 'Garden Rose', 12000, 18);

        $this->get(route('customer.diy'))
            ->assertOk()
            ->assertSee('Create Your Bouquet')
            ->assertSee('Choose your stems')
            ->assertSee($flower->name)
            ->assertSee($category->name)
            ->assertSee('Rp 12.000')
            ->assertSee('18 available')
            ->assertSee('Bouquet summary')
            ->assertSee('300 characters')
            ->assertSee('Add to Cart')
            ->assertSee('Your flower stock is checked again when you add this bouquet.');
    }

    public function test_diy_bouquet_hides_inactive_and_out_of_stock_flowers(): void
    {
        $category = $this->category('Fresh Flowers');
        $availableFlower = $this->flower($category, 'Available Tulip', 9000, 5);
        $inactiveFlower = $this->flower($category, 'Inactive Peony', 15000, 12, false);
        $outOfStockFlower = $this->flower($category, 'Sold Out Lily', 11000, 0);

        $this->get(route('customer.diy'))
            ->assertOk()
            ->assertSee($availableFlower->name)
            ->assertDontSee($inactiveFlower->name)
            ->assertDontSee($outOfStockFlower->name);
    }

    public function test_diy_bouquet_shows_a_friendly_empty_inventory_state(): void
    {
        $this->view('customer.diy', [
            'flowers' => collect(),
            'builderFlowers' => collect(),
        ])
            ->assertSee('A fresh delivery is on its way')
            ->assertSee('There are no flowers available for the bouquet builder right now.');
    }

    private function category(string $name): Category
    {
        $uniqueName = $this->uniqueTestValue($name);

        return Category::create([
            'name' => $uniqueName,
            'slug' => str($uniqueName)->slug()->toString(),
        ]);
    }

    private function flower(Category $category, string $name, int $price, int $stock, bool $isActive = true): Flower
    {
        return Flower::create([
            'category_id' => $category->id,
            'name' => $this->uniqueTestValue($name),
            'price_per_stem' => $price,
            'stock' => $stock,
            'is_active' => $isActive,
        ]);
    }

    private function uniqueTestValue(string $prefix): string
    {
        return $prefix.'-'.Str::uuid();
    }
}
