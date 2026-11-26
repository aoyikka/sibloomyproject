<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_replace_remove_and_deactivate_qris_method_images(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post(route('admin.payment-methods.store'), [
            'type' => PaymentMethod::TYPE_QRIS,
            'display_name' => 'SIBLOOMY QRIS',
            'is_active' => 1,
            'qris_image' => UploadedFile::fake()->image('qris.jpg'),
        ])->assertSessionHasNoErrors();

        $method = PaymentMethod::query()->where('display_name', 'SIBLOOMY QRIS')->firstOrFail();
        $originalImage = $method->qris_image;
        Storage::disk('public')->assertExists($originalImage);
        $this->assertTrue(PaymentMethod::active()->whereKey($method->id)->exists());

        $this->put(route('admin.payment-methods.update', $method), [
            'display_name' => 'SIBLOOMY QRIS Updated',
            'is_active' => 1,
            'qris_image' => UploadedFile::fake()->image('qris-new.webp'),
        ])->assertSessionHasNoErrors();

        $replacementImage = $method->fresh()->qris_image;
        $this->assertNotSame($originalImage, $replacementImage);
        Storage::disk('public')->assertMissing($originalImage);
        Storage::disk('public')->assertExists($replacementImage);

        $this->put(route('admin.payment-methods.update', $method), [
            'display_name' => 'SIBLOOMY QRIS Updated',
            'is_active' => 1,
            'qris_image' => UploadedFile::fake()->create('invalid.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('qris_image');
        $this->assertSame($replacementImage, $method->fresh()->qris_image);
        Storage::disk('public')->assertExists($replacementImage);

        $this->put(route('admin.payment-methods.update', $method), [
            'display_name' => 'SIBLOOMY QRIS Updated',
            'is_active' => 0,
            'remove_qris_image' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNull($method->fresh()->qris_image);
        $this->assertFalse($method->fresh()->is_active);
        Storage::disk('public')->assertMissing($replacementImage);

        $this->patch(route('admin.payment-methods.toggle-active', $method))
            ->assertRedirect(route('admin.payment-methods.index'));
        $this->assertDatabaseHas('payment_methods', ['id' => $method->id, 'is_active' => true]);
        $this->patch(route('admin.payment-methods.toggle-active', $method))
            ->assertRedirect(route('admin.payment-methods.index'));
        $this->assertDatabaseHas('payment_methods', ['id' => $method->id, 'is_active' => false]);
        $this->assertFalse(PaymentMethod::active()->whereKey($method->id)->exists());
        $this->delete(route('admin.payment-methods.destroy', $method))
            ->assertRedirect(route('admin.payment-methods.index'));
        $this->assertDatabaseMissing('payment_methods', ['id' => $method->id]);
    }

    public function test_bank_transfer_requires_account_details_and_referenced_methods_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());

        $this->from(route('admin.payment-methods.create'))
            ->post(route('admin.payment-methods.store'), [
                'type' => PaymentMethod::TYPE_BANK_TRANSFER,
                'display_name' => 'Bank Mandiri',
                'is_active' => 1,
            ])->assertSessionHasErrors(['account_name', 'account_number']);

        $this->post(route('admin.payment-methods.store'), [
            'type' => PaymentMethod::TYPE_BANK_TRANSFER,
            'display_name' => 'Valid Bank',
            'account_name' => 'SIBLOOMY Flowers',
            'account_number' => '1234567890',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payment_methods', [
            'type' => PaymentMethod::TYPE_BANK_TRANSFER,
            'display_name' => 'Valid Bank',
            'account_name' => 'SIBLOOMY Flowers',
            'account_number' => '1234567890',
        ]);

        $method = PaymentMethod::create([
            'type' => PaymentMethod::TYPE_BANK_TRANSFER,
            'display_name' => 'Bank Mandiri',
            'account_name' => 'SIBLOOMY',
            'account_number' => '00123456789',
            'is_active' => true,
        ]);
        $order = $this->order();
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 125,
            'status' => Payment::STATUS_REJECTED,
        ]);

        $this->get(route('admin.payment-methods.index'))
            ->assertOk()
            ->assertSee('Bank Mandiri')
            ->assertSee('00123456789');
        $this->delete(route('admin.payment-methods.destroy', $method))
            ->assertRedirect(route('admin.payment-methods.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('payment_methods', ['id' => $method->id]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'payment_method_id' => $method->id]);

        $this->patch(route('admin.payment-methods.toggle-active', $method));
        $this->assertDatabaseHas('payment_methods', ['id' => $method->id, 'is_active' => false]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'payment_method_id' => $method->id]);
    }

    public function test_payment_records_can_be_searched_filtered_and_inspected_without_status_actions(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $method = PaymentMethod::create([
            'type' => PaymentMethod::TYPE_BANK_TRANSFER,
            'display_name' => 'Test BCA',
            'account_name' => 'SIBLOOMY',
            'account_number' => '99887766',
            'is_active' => false,
        ]);
        $order = $this->order([
            'order_code' => 'PAYMENT-'.Str::upper(Str::random(8)),
            'customer_name' => 'Payment Search Guest',
        ]);
        $proof = UploadedFile::fake()->image('transfer-proof.png')->store('payment-proofs', 'public');
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'proof_image' => $proof,
            'amount' => 125,
            'status' => Payment::STATUS_REJECTED,
        ]);

        $this->get(route('admin.payments.index', [
            'search' => 'Payment Search',
            'status' => Payment::STATUS_REJECTED,
            'payment_method_id' => $method->id,
        ]))->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('Payment Search Guest')
            ->assertSee('Rejected')
            ->assertSee('Test BCA');

        $this->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee($order->customer_name)
            ->assertSee('Open order to review / manage status')
            ->assertSee(route('admin.orders.show', $order))
            ->assertSee(Storage::disk('public')->url($proof))
            ->assertDontSee('Confirm Payment');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_REJECTED,
        ]);
        $this->assertFalse(Route::has('admin.payments.confirm'));
    }

    public function test_payment_and_payment_method_routes_require_admin_authorization(): void
    {
        $method = PaymentMethod::create([
            'type' => PaymentMethod::TYPE_BANK_TRANSFER,
            'display_name' => 'Access Test Bank',
            'account_name' => 'SIBLOOMY',
            'account_number' => '123456',
            'is_active' => true,
        ]);
        $order = $this->order();
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount' => 10,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->get(route('admin.payments.index'))->assertRedirect(route('login'));
        $this->get(route('admin.payment-methods.index'))->assertRedirect(route('login'));
        $this->get(route('admin.payments.show', $payment))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.payments.index'))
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

    private function order(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'ORD-'.Str::upper(Str::random(10)),
            'customer_name' => 'Payment Customer',
            'whatsapp_number' => '08123456789',
            'pickup_date' => now()->addDay()->toDateString(),
            'pickup_time' => '12:00:00',
            'subtotal' => 125,
            'total' => 125,
            'status' => Order::STATUS_PENDING_CONFIRMATION,
        ], $attributes));
    }
}
