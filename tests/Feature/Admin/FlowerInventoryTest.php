<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Flower;
use App\Models\InventoryAdjustment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemComponent;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FlowerInventoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_search_edit_and_delete_a_flower_without_editing_stock(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();
        $suffix = Str::lower(Str::random(10));

        $this->post(route('admin.flowers.store'), [
            'name' => 'Test Flower '.$suffix,
            'category_id' => $category->id,
            'description' => 'A flower for testing.',
            'price_per_stem' => '1.25',
            'initial_stock' => 5,
            'is_active' => 1,
        ])->assertRedirect(route('admin.flowers.index'));

        $flower = Flower::query()->where('name', 'Test Flower '.$suffix)->firstOrFail();
        $this->assertSame($category->id, $flower->category_id);
        $this->assertSame(5, $flower->stock);

        $this->get(route('admin.flowers.index', [
            'search' => $flower->name,
            'category_id' => $category->id,
            'stock_status' => 'low_stock',
        ]))->assertOk()
            ->assertSee($flower->name)
            ->assertSee($category->name)
            ->assertSee('Low stock');

        $this->get(route('admin.flowers.edit', $flower))->assertOk();

        $this->put(route('admin.flowers.update', $flower), [
            'name' => 'Updated Flower '.$suffix,
            'category_id' => $category->id,
            'description' => null,
            'price_per_stem' => '2.50',
            'is_active' => 1,
            'stock' => 999,
        ])->assertRedirect(route('admin.flowers.index'));

        $this->assertDatabaseHas('flowers', [
            'id' => $flower->id,
            'name' => 'Updated Flower '.$suffix,
            'stock' => 5,
        ]);

        $this->get(route('admin.flowers.show', $flower))->assertOk();
        $this->delete(route('admin.flowers.destroy', $flower))
            ->assertRedirect(route('admin.flowers.index'));
        $this->assertDatabaseMissing('flowers', ['id' => $flower->id]);
    }

    public function test_flower_validation_rejects_invalid_category_price_and_initial_stock(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.flowers.store'), [
            'name' => 'Invalid Flower',
            'category_id' => 0,
            'price_per_stem' => '-1.00',
            'initial_stock' => -2,
            'is_active' => 1,
        ])->assertSessionHasErrors(['category_id', 'price_per_stem', 'initial_stock']);
    }

    public function test_stock_adjustments_are_recorded_and_cannot_reduce_stock_below_zero(): void
    {
        $this->actingAs($this->admin());
        $flower = $this->flower(stock: 5);

        $this->post(route('admin.flowers.adjust-stock.store', $flower), [
            'adjustment_type' => 'addition',
            'quantity' => 4,
            'reason' => 'New stock received',
            'notes' => 'Fresh delivery.',
        ])->assertRedirect(route('admin.flowers.show', $flower));

        $this->assertDatabaseHas('flowers', ['id' => $flower->id, 'stock' => 9]);
        $this->assertDatabaseHas('inventory_adjustments', [
            'flower_id' => $flower->id,
            'adjustment_type' => 'addition',
            'quantity' => 4,
            'reason' => 'New stock received',
        ]);

        $this->post(route('admin.flowers.adjust-stock.store', $flower), [
            'adjustment_type' => 'reduction',
            'quantity' => 3,
            'reason' => 'Damaged flowers',
        ])->assertRedirect(route('admin.flowers.show', $flower));

        $this->assertDatabaseHas('flowers', ['id' => $flower->id, 'stock' => 6]);
        $this->assertSame(2, InventoryAdjustment::query()->where('flower_id', $flower->id)->count());

        $this->post(route('admin.flowers.adjust-stock.store', $flower), [
            'adjustment_type' => 'reduction',
            'quantity' => 7,
            'reason' => 'Wilted flowers',
        ])->assertSessionHasErrors('quantity');

        $this->post(route('admin.flowers.adjust-stock.store', $flower), [
            'adjustment_type' => 'addition',
            'quantity' => 0,
            'reason' => 'Stock correction',
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('flowers', ['id' => $flower->id, 'stock' => 6]);
        $this->assertSame(2, InventoryAdjustment::query()->where('flower_id', $flower->id)->count());

        $this->get(route('admin.inventory-adjustments.index', ['flower_id' => $flower->id]))
            ->assertOk()
            ->assertSee('New stock received')
            ->assertSee('Damaged flowers')
            ->assertSee('Fresh delivery.');
    }

    public function test_flowers_referenced_by_products_orders_or_adjustments_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());

        $productFlower = $this->flower();
        $product = Product::create([
            'name' => 'Test Bouquet '.Str::lower(Str::random(8)),
            'price' => 12.50,
        ]);
        ProductIngredient::create([
            'product_id' => $product->id,
            'flower_id' => $productFlower->id,
            'stems_required' => 2,
        ]);

        $this->delete(route('admin.flowers.destroy', $productFlower))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('flowers', ['id' => $productFlower->id]);

        $orderFlower = $this->flower();
        $order = Order::create([
            'order_code' => 'TEST-'.Str::upper(Str::random(10)),
            'customer_name' => 'Test Customer',
            'whatsapp_number' => '08123456789',
            'pickup_date' => now()->addDay()->toDateString(),
            'pickup_time' => '12:00:00',
            'subtotal' => 10,
            'total' => 10,
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'item_type' => OrderItem::TYPE_DIY,
            'item_name' => 'Test Bouquet',
            'quantity' => 1,
            'unit_price' => 10,
            'subtotal' => 10,
        ]);
        OrderItemComponent::create([
            'order_item_id' => $orderItem->id,
            'flower_id' => $orderFlower->id,
            'flower_name' => $orderFlower->name,
            'stems_per_unit' => 1,
        ]);

        $this->delete(route('admin.flowers.destroy', $orderFlower))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('flowers', ['id' => $orderFlower->id]);

        $adjustedFlower = $this->flower();
        InventoryAdjustment::create([
            'flower_id' => $adjustedFlower->id,
            'adjustment_type' => InventoryAdjustment::TYPE_ADDITION,
            'quantity' => 1,
            'reason' => 'Stock correction',
        ]);

        $this->delete(route('admin.flowers.destroy', $adjustedFlower))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('flowers', ['id' => $adjustedFlower->id]);
    }

    public function test_inactive_flowers_cannot_be_used_in_new_compositions_or_order_components(): void
    {
        $this->actingAs($this->admin());
        $flower = $this->flower();
        $this->patch(route('admin.flowers.toggle-active', $flower))
            ->assertRedirect(route('admin.flowers.index'));

        $this->assertDatabaseHas('flowers', ['id' => $flower->id, 'is_active' => false]);
        $this->assertFalse(Flower::active()->whereKey($flower->id)->exists());

        $product = Product::create([
            'name' => 'Inactive Flower Bouquet '.Str::lower(Str::random(8)),
            'price' => 12.50,
        ]);

        try {
            ProductIngredient::create([
                'product_id' => $product->id,
                'flower_id' => $flower->id,
                'stems_required' => 1,
            ]);
            $this->fail('Inactive flowers must not be added to product compositions.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('flower_id', $exception->errors());
        }

        $order = Order::create([
            'order_code' => 'TEST-'.Str::upper(Str::random(10)),
            'customer_name' => 'Test Customer',
            'whatsapp_number' => '08123456789',
            'pickup_date' => now()->addDay()->toDateString(),
            'pickup_time' => '12:00:00',
            'subtotal' => 10,
            'total' => 10,
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'item_type' => OrderItem::TYPE_DIY,
            'item_name' => 'Test Bouquet',
            'quantity' => 1,
            'unit_price' => 10,
            'subtotal' => 10,
        ]);

        try {
            OrderItemComponent::create([
                'order_item_id' => $orderItem->id,
                'flower_id' => $flower->id,
                'flower_name' => $flower->name,
                'stems_per_unit' => 1,
            ]);
            $this->fail('Inactive flowers must not be added to new order components.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('flower_id', $exception->errors());
        }
    }

    public function test_flower_and_adjustment_routes_require_admin_authorization(): void
    {
        $this->get(route('admin.flowers.index'))->assertRedirect(route('login'));
        $this->get(route('admin.inventory-adjustments.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.flowers.index'))
            ->assertForbidden();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function category(): Category
    {
        $suffix = Str::lower(Str::random(10));

        return Category::create([
            'name' => 'Test Category '.$suffix,
            'slug' => 'test-category-'.$suffix,
        ]);
    }

    private function flower(int $stock = 5): Flower
    {
        return Flower::create([
            'category_id' => $this->category()->id,
            'name' => 'Test Flower '.Str::lower(Str::random(10)),
            'price_per_stem' => 1.25,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }
}
