<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Flower;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemComponent;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_search_filter_and_view_customer_order_payment_and_component_snapshots(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $flower = $this->flower();
        $order = $this->order([
            'order_code' => 'SEARCH-'.Str::upper(Str::random(8)),
            'customer_name' => 'Order Search Customer',
            'whatsapp_number' => '+628123456789',
            'customer_email' => 'customer@example.com',
        ]);
        $item = $this->item($order, OrderItem::TYPE_DIY, 'Custom Blush Bouquet', 2, 30, 60);
        $this->createComponentSnapshot($item, $flower, 3);
        $proof = UploadedFile::fake()->image('proof.png')->store('payment-proofs', 'public');
        $this->payment($order, $proof, 60);

        $this->get(route('admin.orders.index', [
            'search' => 'SEARCH-',
            'status' => Order::STATUS_PENDING_CONFIRMATION,
            'pickup_date' => $order->pickup_date->toDateString(),
        ]))->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Order Search Customer')
            ->assertSee('+628123456789')
            ->assertSee('Pending');

        $this->get(route('admin.orders.index', ['search' => '+628123456789']))
            ->assertOk()
            ->assertSee($order->order_code);
        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->customer_email)
            ->assertSee($order->customer_name)
            ->assertSee('+628123456789')
            ->assertSee('Custom Blush Bouquet')
            ->assertSee($flower->name)
            ->assertSee('6 stems total')
            ->assertSee('Test bank transfer')
            ->assertSee('60.00')
            ->assertSee(Storage::disk('public')->url($proof));
    }

    public function test_confirmation_verifies_payment_atomically_and_rejection_requires_a_reason_without_deducting_stock(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $flower = $this->flower(stock: 20);
        $confirmOrder = $this->order(['total' => 10, 'subtotal' => 10]);
        $confirmItem = $this->item($confirmOrder, OrderItem::TYPE_FLOWER_STEM, 'Single Rose', 2, 5, 10);
        $this->createComponentSnapshot($confirmItem, $flower, 1);
        $payment = $this->payment($confirmOrder, 'payment-proofs/confirmation.png', 10);

        $this->post(route('admin.orders.confirm', $confirmOrder))
            ->assertRedirect(route('admin.orders.show', $confirmOrder));
        $this->assertDatabaseHas('orders', ['id' => $confirmOrder->id, 'status' => Order::STATUS_CONFIRMED]);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $this->assertNotNull($payment->fresh()->verified_at);
        $this->assertSame(20, $flower->fresh()->stock);

        $rejectOrder = $this->order();
        $rejectPayment = $this->payment($rejectOrder, null, 25);
        $this->from(route('admin.orders.show', $rejectOrder))
            ->post(route('admin.orders.reject', $rejectOrder), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('orders', ['id' => $rejectOrder->id, 'status' => Order::STATUS_PENDING_CONFIRMATION]);

        $this->post(route('admin.orders.reject', $rejectOrder), ['reason' => 'Payment proof is incomplete.'])
            ->assertRedirect(route('admin.orders.show', $rejectOrder));
        $this->assertDatabaseHas('orders', [
            'id' => $rejectOrder->id,
            'status' => Order::STATUS_CANCELLED,
            'rejection_reason' => 'Payment proof is incomplete.',
        ]);
        $this->assertDatabaseHas('payments', ['id' => $rejectPayment->id, 'status' => Payment::STATUS_REJECTED]);
        $this->assertSame(20, $flower->fresh()->stock);
    }

    public function test_incomplete_or_inconsistent_payment_and_invalid_transitions_are_rejected(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $order = $this->order();

        $this->post(route('admin.orders.confirm', $order))->assertSessionHasErrors('payment');
        $this->post(route('admin.orders.start-processing', $order))->assertSessionHasErrors('status');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => Order::STATUS_PENDING_CONFIRMATION]);

        $method = $this->paymentMethod();
        $missingProofPayment = Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'proof_image' => null,
            'amount' => $order->total,
            'status' => Payment::STATUS_PENDING,
        ]);
        $this->post(route('admin.orders.confirm', $order))->assertSessionHasErrors('payment');
        $missingProofPayment->delete();

        $inconsistentPayment = $this->payment($order, 'payment-proofs/mismatched.png', 99);
        $this->post(route('admin.orders.confirm', $order))->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('payments', [
            'id' => $inconsistentPayment->id,
            'status' => Payment::STATUS_PENDING,
        ]);

        $confirmedOrder = $this->order(['status' => Order::STATUS_CONFIRMED]);
        $this->post(route('admin.orders.ready-for-pickup', $confirmedOrder))->assertSessionHasErrors('status');
        $this->post(route('admin.orders.complete', $confirmedOrder))->assertSessionHasErrors('status');
        $this->assertDatabaseHas('orders', ['id' => $confirmedOrder->id, 'status' => Order::STATUS_CONFIRMED]);
    }

    public function test_processing_deducts_aggregated_snapshot_quantities_once_across_all_item_types(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $rose = $this->flower(stock: 20);
        $tulip = $this->flower(stock: 10);
        $carnation = $this->flower(stock: 20);
        $product = Product::create([
            'name' => 'Snapshot Bouquet '.Str::lower(Str::random(6)),
            'price' => 80,
            'is_active' => true,
        ]);
        $order = $this->order([
            'status' => Order::STATUS_CONFIRMED,
            'total' => 100,
            'subtotal' => 100,
        ]);

        $readyMade = $this->item($order, OrderItem::TYPE_READY_MADE, $product->name, 2, 40, 80, $product);
        $this->createComponentSnapshot($readyMade, $rose, 3);
        $this->createComponentSnapshot($readyMade, $tulip, 2);

        $diy = $this->item($order, OrderItem::TYPE_DIY, 'Custom bouquet snapshot', 3, 5, 15);
        $this->createComponentSnapshot($diy, $rose, 1);
        $this->createComponentSnapshot($diy, $carnation, 2);

        $single = $this->item($order, OrderItem::TYPE_FLOWER_STEM, $carnation->name, 5, 1, 5);
        $this->createComponentSnapshot($single, $carnation, 1);

        $payment = $this->payment($order, 'payment-proofs/verified.png', 100, Payment::STATUS_VERIFIED);
        $payment->update(['verified_at' => now()]);

        $this->post(route('admin.orders.start-processing', $order))
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => Order::STATUS_PROCESSING]);
        $this->assertNotNull($order->fresh()->stock_deducted_at);
        $this->assertSame(11, $rose->fresh()->stock);
        $this->assertSame(6, $tulip->fresh()->stock);
        $this->assertSame(9, $carnation->fresh()->stock);

        $this->post(route('admin.orders.start-processing', $order))->assertSessionHasErrors('status');
        $this->assertSame(11, $rose->fresh()->stock);
        $this->assertSame(6, $tulip->fresh()->stock);
        $this->assertSame(9, $carnation->fresh()->stock);

        $this->post(route('admin.orders.ready-for-pickup', $order))->assertRedirect(route('admin.orders.show', $order));
        $this->post(route('admin.orders.complete', $order))->assertRedirect(route('admin.orders.show', $order));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => Order::STATUS_COMPLETED]);
        $this->assertSame(11, $rose->fresh()->stock);
    }

    public function test_insufficient_stock_rolls_back_all_deductions_and_does_not_start_processing(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $availableFlower = $this->flower(stock: 10);
        $shortFlower = $this->flower(stock: 1);
        $order = $this->order(['status' => Order::STATUS_CONFIRMED, 'total' => 30, 'subtotal' => 30]);
        $item = $this->item($order, OrderItem::TYPE_DIY, 'Two-flower arrangement', 1, 30, 30);
        $this->createComponentSnapshot($item, $availableFlower, 3);
        $this->createComponentSnapshot($item, $shortFlower, 2);
        $payment = $this->payment($order, 'payment-proofs/verified.png', 30, Payment::STATUS_VERIFIED);
        $payment->update(['verified_at' => now()]);

        $this->post(route('admin.orders.start-processing', $order))->assertSessionHasErrors('stock');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CONFIRMED,
            'stock_deducted_at' => null,
        ]);
        $this->assertSame(10, $availableFlower->fresh()->stock);
        $this->assertSame(1, $shortFlower->fresh()->stock);
    }

    public function test_order_routes_require_admin_authorization(): void
    {
        $order = $this->order();
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->get(route('admin.orders.show', $order))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.index'))
            ->assertForbidden();
    }

    public function test_order_listing_paginates(): void
    {
        $this->actingAs($this->admin());
        $timestamp = now()->toDateTimeString();
        $orders = [];

        for ($index = 0; $index < 16; $index++) {
            $orders[] = [
                'order_code' => 'PAGE-'.Str::upper(Str::random(10)),
                'customer_name' => 'Pagination Customer '.$index,
                'whatsapp_number' => '08123456789',
                'pickup_date' => now()->addDays(2)->toDateString(),
                'pickup_time' => '12:00:00',
                'subtotal' => 10,
                'total' => 10,
                'status' => Order::STATUS_PENDING_CONFIRMATION,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        DB::table('orders')->insert($orders);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Next');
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

    private function order(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'ORD-'.Str::upper(Str::random(10)),
            'customer_name' => 'Guest Customer',
            'whatsapp_number' => '08123456789',
            'customer_email' => null,
            'pickup_date' => now()->addDays(2)->toDateString(),
            'pickup_time' => '13:30:00',
            'subtotal' => 100,
            'total' => 100,
            'status' => Order::STATUS_PENDING_CONFIRMATION,
        ], $attributes));
    }

    private function item(
        Order $order,
        string $type,
        string $name,
        int $quantity,
        float $unitPrice,
        float $subtotal,
        ?Product $product = null
    ): OrderItem {
        return OrderItem::create([
            'order_id' => $order->id,
            'item_type' => $type,
            'product_id' => $product?->id,
            'item_name' => $name,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
        ]);
    }

    private function createComponentSnapshot(OrderItem $item, Flower $flower, int $stemsPerUnit): OrderItemComponent
    {
        return OrderItemComponent::create([
            'order_item_id' => $item->id,
            'flower_id' => $flower->id,
            'flower_name' => $flower->name,
            'stems_per_unit' => $stemsPerUnit,
        ]);
    }

    private function payment(
        Order $order,
        ?string $proofImage,
        float $amount,
        string $status = Payment::STATUS_PENDING
    ): Payment {
        if ($proofImage !== null && ! Storage::disk('public')->exists($proofImage)) {
            Storage::disk('public')->put($proofImage, 'test payment proof');
        }

        return Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $this->paymentMethod()->id,
            'proof_image' => $proofImage,
            'amount' => $amount,
            'status' => $status,
            'verified_at' => $status === Payment::STATUS_VERIFIED ? now() : null,
        ]);
    }

    private function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::create([
            'type' => PaymentMethod::TYPE_BANK_TRANSFER,
            'display_name' => 'Test bank transfer',
            'account_name' => 'Test Seller',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);
    }

    private function flower(int $stock = 50): Flower
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::create([
            'name' => 'Test category '.$suffix,
            'slug' => 'test-category-'.$suffix,
        ]);

        return Flower::create([
            'category_id' => $category->id,
            'name' => 'Test flower '.$suffix,
            'price_per_stem' => 1.25,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }
}
