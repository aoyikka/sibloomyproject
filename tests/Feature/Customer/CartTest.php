<?php

namespace Tests\Feature\Customer;

use App\Models\Category;
use App\Models\Flower;
use App\Models\Product;
use App\Models\ProductIngredient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ready_made_bouquet_can_be_added_and_uses_database_price(): void
    {
        [$product, $flower] = $this->bouquet('Blush Bouquet', 45000, 30, 3);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.products.store', $product), ['quantity' => 2, 'unit_price' => 1])
            ->assertRedirect(route('customer.cart'))
            ->assertSessionHas('customer_cart.items.product-'.$product->id.'.quantity', 2);

        $this->assertSame(30, $flower->fresh()->stock);
        $this->get(route('customer.cart'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Rp 45.000 each')
            ->assertSee('Rp 90.000');
    }

    public function test_diy_bouquet_can_be_added_with_current_price_and_customer_note(): void
    {
        $rose = $this->flower('Garden Rose', 12000, 10);
        $tulip = $this->flower('Spring Tulip', 8000, 10);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.diy.store'), [
                'flowers' => [
                    ['flower_id' => $rose->id, 'quantity' => 2],
                    ['flower_id' => $tulip->id, 'quantity' => 1],
                ],
                'note' => 'Please keep the colors soft.',
                'total' => 1,
            ])
            ->assertRedirect(route('customer.cart'));

        $this->assertSame(10, $rose->fresh()->stock);
        $this->assertSame(10, $tulip->fresh()->stock);
        $this->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('DIY bouquet')
            ->assertSee('Garden Rose')
            ->assertSee('Spring Tulip')
            ->assertSee('Please keep the colors soft.')
            ->assertSee('Rp 32.000');
    }

    public function test_diy_bouquet_can_be_edited_without_changing_its_cart_key(): void
    {
        $flower = $this->flower('Blush Rose', 12000, 10);
        $itemKey = 'diy-'.Str::uuid();
        $items = [
            $itemKey => [
                'type' => 'diy',
                'flowers' => [$flower->id => 2],
                'note' => 'Original note.',
            ],
        ];

        $this->withSession(['customer_cart' => ['items' => $items]])
            ->get(route('customer.diy', ['edit' => $itemKey]))
            ->assertOk()
            ->assertSee('Edit Your Bouquet')
            ->assertSee('Update Cart')
            ->assertSee('Original note.')
            ->assertSee('name="edit_item_key" value="'.$itemKey.'"', false);

        $response = $this->post(route('customer.cart.diy.store'), [
            'edit_item_key' => $itemKey,
            'flowers' => [
                ['flower_id' => $flower->id, 'quantity' => 3],
            ],
            'note' => 'Updated note.',
        ]);
        $response->assertRedirect(route('customer.cart'))
            ->assertSessionHas('customer_cart.items', function (array $storedItems) use ($itemKey, $flower): bool {
                return array_keys($storedItems) === [$itemKey]
                    && $storedItems[$itemKey]['flowers'] === [$flower->id => 3]
                    && $storedItems[$itemKey]['note'] === 'Updated note.';
            });

    }

    public function test_invalid_diy_edit_does_not_replace_the_existing_cart_item(): void
    {
        $flower = $this->flower('Limited Rose', 12000, 3);
        $itemKey = 'diy-'.Str::uuid();
        $original = [
            $itemKey => [
                'type' => 'diy',
                'flowers' => [$flower->id => 2],
                'note' => 'Keep as is.',
            ],
        ];

        $response = $this->withSession(['customer_cart' => ['items' => $original]])
            ->from(route('customer.diy', ['edit' => $itemKey]))
            ->post(route('customer.cart.diy.store'), [
                'edit_item_key' => $itemKey,
                'flowers' => [
                    ['flower_id' => $flower->id, 'quantity' => 4],
                ],
                'note' => 'This should not be saved.',
            ]);
        $response->assertSessionHasErrors('flowers')
            ->assertSessionHas('customer_cart.items', $original);
    }

    public function test_ready_made_quantity_can_be_updated(): void
    {
        [$product] = $this->bouquet('Rose Garden', 45000, 30, 3);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.products.store', $product), ['quantity' => 1])
            ->assertRedirect(route('customer.cart'));

        $this->patch(route('customer.cart.products.update', $product), ['quantity' => 3])
            ->assertRedirect(route('customer.cart'));

        $this->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('value="3"', false)
            ->assertSee('Rp 135.000');
    }

    public function test_ready_made_quantity_update_rechecks_current_flower_stock(): void
    {
        [$product, $flower] = $this->bouquet('Stock Checked Bouquet', 45000, 10, 2);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.products.store', $product), ['quantity' => 2])
            ->assertRedirect(route('customer.cart'));

        $flower->update(['stock' => 3]);

        $this->patch(route('customer.cart.products.update', $product), ['quantity' => 2])
            ->assertSessionHasErrors('quantity')
            ->assertSessionHas('customer_cart.items.product-'.$product->id.'.quantity', 2);
    }

    public function test_cart_items_can_be_removed(): void
    {
        [$product] = $this->bouquet('Sweet Peony', 52000, 30, 3);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.products.store', $product), ['quantity' => 1])
            ->assertRedirect(route('customer.cart'));

        $this->delete(route('customer.cart.items.destroy', 'product-'.$product->id))
            ->assertRedirect(route('customer.cart'));

        $this->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Your cart is waiting to bloom.')
            ->assertDontSee($product->name);
    }

    public function test_cart_total_combines_ready_made_and_diy_subtotals(): void
    {
        [$product] = $this->bouquet('Evening Bouquet', 45000, 30, 3);
        $flower = $this->flower('White Freesia', 10000, 10);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.products.store', $product), ['quantity' => 2])
            ->assertRedirect(route('customer.cart'));

        $this->post(route('customer.cart.diy.store'), [
            'flowers' => [
                ['flower_id' => $flower->id, 'quantity' => 2],
            ],
        ])->assertRedirect(route('customer.cart'));

        $this->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Rp 110.000');
    }

    public function test_empty_cart_displays_shop_actions_and_active_cart_navigation(): void
    {
        $this->withSession(['customer_cart' => ['items' => []]])
            ->get(route('customer.cart'))
            ->assertOk()
            ->assertSee('Your cart is waiting to bloom.')
            ->assertSee('Explore the shop')
            ->assertSee('Create your bouquet')
            ->assertSee('aria-label="View cart"', false)
            ->assertSee('bg-rose-50 text-rose-500', false);
    }

    public function test_cart_contents_persist_across_customer_requests_and_show_badge_count(): void
    {
        [$product] = $this->bouquet('Blush Tulip Bouquet', 45000, 30, 3);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.products.store', $product), ['quantity' => 2])
            ->assertRedirect(route('customer.cart'));

        $this->get(route('customer.shop'))
            ->assertOk()
            ->assertSee('aria-label="View cart (2 items)"', false)
            ->assertSee('>2</span>', false);

        $this->get(route('customer.cart'))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_inactive_and_insufficient_stock_products_are_rejected(): void
    {
        [$inactiveProduct] = $this->bouquet('Inactive Bouquet', 45000, 30, 3, false);
        [$unavailableProduct] = $this->bouquet('Unavailable Bouquet', 45000, 2, 3);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->from(route('customer.products.show', $inactiveProduct))
            ->post(route('customer.cart.products.store', $inactiveProduct), ['quantity' => 1])
            ->assertSessionHasErrors('quantity')
            ->assertSessionMissing('customer_cart.items.product-'.$inactiveProduct->id);

        $this->from(route('customer.products.show', $unavailableProduct))
            ->post(route('customer.cart.products.store', $unavailableProduct), ['quantity' => 1])
            ->assertSessionHasErrors('quantity')
            ->assertSessionMissing('customer_cart.items.product-'.$unavailableProduct->id);
    }

    public function test_diy_bouquet_with_insufficient_flower_stock_is_rejected(): void
    {
        $flower = $this->flower('Limited Daisy', 7000, 2);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->from(route('customer.diy'))
            ->post(route('customer.cart.diy.store'), [
                'flowers' => [
                    ['flower_id' => $flower->id, 'quantity' => 3],
                ],
            ])
            ->assertSessionHasErrors('flowers')
            ->assertSessionHas('customer_cart.items', []);
    }

    public function test_cart_rechecks_combined_stock_across_product_and_diy_items(): void
    {
        [$product, $flower] = $this->bouquet('Shared Stem Bouquet', 45000, 5, 3);

        $this->withSession(['customer_cart' => ['items' => []]])
            ->post(route('customer.cart.products.store', $product), ['quantity' => 1])
            ->assertRedirect(route('customer.cart'));

        $this->from(route('customer.diy'))
            ->post(route('customer.cart.diy.store'), [
                'flowers' => [
                    ['flower_id' => $flower->id, 'quantity' => 3],
                ],
            ])
            ->assertSessionHasErrors('flowers')
            ->assertSessionHas('customer_cart.items.product-'.$product->id.'.quantity', 1);

        $this->assertSame(5, $flower->fresh()->stock);
    }

    public function test_diy_navigation_is_highlighted_on_the_builder_page(): void
    {
        $this->get(route('customer.diy'))
            ->assertOk()
            ->assertSee('class="text-sm transition hover:text-rose-500 font-semibold text-rose-500">DIY Bouquet', false);
    }

    public function test_shop_navigation_is_highlighted_on_the_catalog_page(): void
    {
        $this->get(route('customer.shop'))
            ->assertOk()
            ->assertSee('class="inline-flex items-center gap-1.5 text-sm transition hover:text-rose-500 font-semibold text-rose-500"', false);
    }

    private function bouquet(string $name, int $price, int $stock, int $stems, bool $isActive = true): array
    {
        $flower = $this->flower($name.' Flower', 9000, $stock);
        $product = Product::create([
            'name' => $this->uniqueTestValue($name),
            'description' => 'A bouquet made for a thoughtful moment.',
            'price' => $price,
            'is_active' => $isActive,
            'primary_color' => 'pink',
            'secondary_colors' => [],
        ]);
        ProductIngredient::create([
            'product_id' => $product->id,
            'flower_id' => $flower->id,
            'stems_required' => $stems,
        ]);

        return [$product, $flower];
    }

    private function flower(string $name, int $price, int $stock): Flower
    {
        $categoryName = $this->uniqueTestValue('Flower Category');
        $category = Category::create([
            'name' => $categoryName,
            'slug' => str($categoryName)->slug()->toString(),
        ]);

        return Flower::create([
            'category_id' => $category->id,
            'name' => $this->uniqueTestValue($name),
            'price_per_stem' => $price,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }

    private function uniqueTestValue(string $prefix): string
    {
        return $prefix.'-'.Str::uuid();
    }
}
