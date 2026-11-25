<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Flower;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_view_edit_and_delete_a_ready_made_product(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $rose = $this->flower();
        $tulip = $this->flower();
        $lily = $this->flower();
        $name = 'Test Bouquet '.Str::lower(Str::random(8));

        $this->post(route('admin.products.store'), [
            'name' => $name,
            'description' => 'A composed bouquet.',
            'price' => '45.50',
            'is_active' => 1,
            'primary_color' => 'pink',
            'secondary_colors' => ['white', 'peach'],
            'image' => UploadedFile::fake()->image('bouquet.jpg'),
            'ingredients' => [
                ['flower_id' => $rose->id, 'stems_required' => 3],
                ['flower_id' => $tulip->id, 'stems_required' => 2],
            ],
        ])->assertSessionHasNoErrors();

        $product = Product::query()->where('name', $name)->firstOrFail();
        $this->assertSame(2, $product->ingredients()->count());
        $this->assertSame('pink', $product->primary_color);
        $this->assertSame(['white', 'peach'], $product->secondary_colors);
        $this->assertSame(50, $rose->fresh()->stock);
        Storage::disk('public')->assertExists($product->image);

        $this->get(route('admin.products.index', ['search' => $name, 'status' => 'active']))
            ->assertOk()
            ->assertSee($name)
            ->assertSee('45.50')
            ->assertSee('2');
        $this->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee($rose->name)
            ->assertSee($tulip->name)
            ->assertSee('3 stems')
            ->assertSee('2 stems');
        $this->get(route('admin.products.edit', $product))->assertOk();

        $previousImage = $product->image;
        $this->put(route('admin.products.update', $product), [
            'name' => $name.' Updated',
            'description' => 'Edited without changing the recipe.',
            'price' => '50.00',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_ingredients', [
            'product_id' => $product->id,
            'flower_id' => $rose->id,
            'stems_required' => 3,
        ]);
        $this->assertSame($previousImage, $product->fresh()->image);

        $this->put(route('admin.products.update', $product), [
            'name' => $product->fresh()->name,
            'price' => '50.00',
            'is_active' => 1,
            'ingredients' => [
                ['flower_id' => $rose->id, 'stems_required' => 4],
                ['flower_id' => $lily->id, 'stems_required' => 2],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_ingredients', [
            'product_id' => $product->id,
            'flower_id' => $rose->id,
            'stems_required' => 4,
        ]);
        $this->assertDatabaseHas('product_ingredients', [
            'product_id' => $product->id,
            'flower_id' => $lily->id,
            'stems_required' => 2,
        ]);
        $this->assertDatabaseMissing('product_ingredients', [
            'product_id' => $product->id,
            'flower_id' => $tulip->id,
        ]);
        $this->assertSame(50, $rose->fresh()->stock);

        $this->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('flowers', ['id' => $rose->id]);
        Storage::disk('public')->assertMissing($previousImage);
    }

    public function test_product_image_can_be_replaced_removed_and_is_retained_when_validation_fails(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $flower = $this->flower();
        $product = $this->productWithFlower($flower);
        $product->image = UploadedFile::fake()->image('original.png')->store('products', 'public');
        $product->save();
        $originalImage = $product->image;

        $this->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'price' => '30.00',
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('replacement.webp'),
            'ingredients' => [['flower_id' => $flower->id, 'stems_required' => 1]],
        ])->assertSessionHasNoErrors();

        $replacement = $product->fresh()->image;
        $this->assertNotSame($originalImage, $replacement);
        Storage::disk('public')->assertMissing($originalImage);
        Storage::disk('public')->assertExists($replacement);

        $this->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'price' => '30.00',
            'is_active' => 1,
            'image' => UploadedFile::fake()->create('invalid.pdf', 10, 'application/pdf'),
            'ingredients' => [['flower_id' => $flower->id, 'stems_required' => 1]],
        ])->assertSessionHasErrors('image');

        $this->assertSame($replacement, $product->fresh()->image);
        Storage::disk('public')->assertExists($replacement);

        $this->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'price' => '30.00',
            'is_active' => 1,
            'remove_image' => 1,
            'ingredients' => [['flower_id' => $flower->id, 'stems_required' => 1]],
        ])->assertSessionHasNoErrors();

        $this->assertNull($product->fresh()->image);
        Storage::disk('public')->assertMissing($replacement);
    }

    public function test_composition_requires_distinct_active_flowers_and_positive_integer_quantities(): void
    {
        $this->actingAs($this->admin());
        $flower = $this->flower();

        $this->post(route('admin.products.store'), [
            'name' => 'Invalid Composition '.Str::lower(Str::random(8)),
            'price' => '10.00',
            'is_active' => 1,
            'primary_color' => 'pink',
            'ingredients' => [
                ['flower_id' => $flower->id, 'stems_required' => 1],
                ['flower_id' => $flower->id, 'stems_required' => 0],
            ],
        ])->assertSessionHasErrors([
            'ingredients.1.flower_id',
            'ingredients.1.stems_required',
        ]);

        $inactive = $this->flower();
        $inactive->update(['is_active' => false]);
        $this->post(route('admin.products.store'), [
            'name' => 'Inactive Composition '.Str::lower(Str::random(8)),
            'price' => '10.00',
            'is_active' => 1,
            'primary_color' => 'pink',
            'ingredients' => [['flower_id' => $inactive->id, 'stems_required' => 1]],
        ])->assertSessionHasErrors('ingredients.0.flower_id');
    }

    public function test_product_with_order_history_cannot_be_deleted_and_inactive_products_are_rejected_for_orders(): void
    {
        $this->actingAs($this->admin());
        $product = $this->productWithFlower($this->flower());
        $order = Order::create([
            'order_code' => 'TEST-'.Str::upper(Str::random(10)),
            'customer_name' => 'Test Customer',
            'whatsapp_number' => '08123456789',
            'pickup_date' => now()->addDay()->toDateString(),
            'pickup_time' => '12:00:00',
            'subtotal' => 25,
            'total' => 25,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'item_type' => OrderItem::TYPE_READY_MADE,
            'product_id' => $product->id,
            'item_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 25,
            'subtotal' => 25,
        ]);

        $this->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        $this->patch(route('admin.products.toggle-active', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);

        try {
            OrderItem::create([
                'order_id' => $order->id,
                'item_type' => OrderItem::TYPE_READY_MADE,
                'product_id' => $product->id,
                'item_name' => $product->name,
                'quantity' => 1,
                'unit_price' => 25,
                'subtotal' => 25,
            ]);
            $this->fail('Inactive products must not be added to new ready-made order items.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_id', $exception->errors());
        }
    }

    public function test_product_routes_require_admin_authorization(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('admin.products.index'))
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

    private function flower(): Flower
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::create([
            'name' => 'Test Category '.$suffix,
            'slug' => 'test-category-'.$suffix,
        ]);

        return Flower::create([
            'category_id' => $category->id,
            'name' => 'Test Flower '.$suffix,
            'price_per_stem' => 1.25,
            'stock' => 50,
            'is_active' => true,
        ]);
    }

    private function productWithFlower(Flower $flower): Product
    {
        $product = Product::create([
            'name' => 'Test Product '.Str::lower(Str::random(8)),
            'price' => 25,
            'is_active' => true,
        ]);
        ProductIngredient::create([
            'product_id' => $product->id,
            'flower_id' => $flower->id,
            'stems_required' => 1,
        ]);

        return $product;
    }
}
