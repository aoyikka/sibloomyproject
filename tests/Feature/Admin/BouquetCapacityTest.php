<?php

namespace Tests\Feature\Admin;

use App\Models\BouquetCapacitySetting;
use App\Models\DailyBouquetCapacity;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class BouquetCapacityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_default_capacity_is_unconfigured_until_admin_sets_it(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.bouquet-capacity.index'))
            ->assertOk()
            ->assertSee('Default capacity has not been configured');
        $this->assertDatabaseMissing('bouquet_capacity_settings', [
            'setting_key' => BouquetCapacitySetting::KEY_DEFAULT,
        ]);

        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 12])
            ->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->assertDatabaseHas('bouquet_capacity_settings', [
            'setting_key' => BouquetCapacitySetting::KEY_DEFAULT,
            'default_capacity' => 12,
        ]);

        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 0])
            ->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->assertDatabaseHas('bouquet_capacity_settings', [
            'setting_key' => BouquetCapacitySetting::KEY_DEFAULT,
            'default_capacity' => 0,
        ]);
    }

    public function test_admin_can_create_edit_filter_and_remove_an_override_to_fall_back_to_default(): void
    {
        $this->actingAs($this->admin());
        $date = now()->addDays(10)->toDateString();
        $otherDate = now()->addDays(11)->toDateString();
        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 15]);

        $this->post(route('admin.bouquet-capacity.overrides.store'), [
            'capacity_date' => $date,
            'capacity' => 8,
        ])->assertRedirect(route('admin.bouquet-capacity.index'));

        $this->post(route('admin.bouquet-capacity.overrides.store'), [
            'capacity_date' => 'not-a-date',
            'capacity' => -1,
        ])->assertSessionHasErrors(['capacity_date', 'capacity']);

        $override = DailyBouquetCapacity::query()->whereDate('capacity_date', $date)->firstOrFail();
        $this->assertSame(8, $override->capacity);

        $this->post(route('admin.bouquet-capacity.overrides.store'), [
            'capacity_date' => $date,
            'capacity' => 9,
        ])->assertSessionHasErrors('capacity_date');

        $this->get(route('admin.bouquet-capacity.index', ['date' => $date]))
            ->assertOk()
            ->assertSee($date)
            ->assertSee('8');
        $this->get(route('admin.bouquet-capacity.index', ['date' => $otherDate]))
            ->assertOk()
            ->assertSee('No override for this date');

        $this->get(route('admin.bouquet-capacity.overrides.edit', $override))->assertOk();
        $this->put(route('admin.bouquet-capacity.overrides.update', $override), [
            'capacity_date' => $otherDate,
            'capacity' => 6,
        ])->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->assertDatabaseHas('daily_bouquet_capacities', [
            'id' => $override->id,
            'capacity_date' => $otherDate,
            'capacity' => 6,
        ]);

        $this->delete(route('admin.bouquet-capacity.overrides.destroy', $override))
            ->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->assertDatabaseMissing('daily_bouquet_capacities', ['id' => $override->id]);
        $this->get(route('admin.bouquet-capacity.index', ['date' => $otherDate]))
            ->assertOk()
            ->assertSee('No override for this date');
    }

    public function test_capacity_usage_counts_ready_made_and_diy_quantities_excluding_stems_and_cancelled_orders(): void
    {
        $this->actingAs($this->admin());
        $date = now()->addDays(8)->toDateString();
        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 30]);
        $override = DailyBouquetCapacity::create([
            'capacity_date' => $date,
            'capacity' => 20,
        ]);

        $this->orderWithItem(Order::STATUS_PENDING_CONFIRMATION, $date, OrderItem::TYPE_READY_MADE, 3);
        $this->orderWithItem(Order::STATUS_CONFIRMED, $date, OrderItem::TYPE_DIY, 2);
        $this->orderWithItem(Order::STATUS_PROCESSING, $date, OrderItem::TYPE_READY_MADE, 4);
        $this->orderWithItem(Order::STATUS_READY_FOR_PICKUP, $date, OrderItem::TYPE_DIY, 1);
        $this->orderWithItem(Order::STATUS_COMPLETED, $date, OrderItem::TYPE_READY_MADE, 2);
        $this->orderWithItem(Order::STATUS_PENDING_CONFIRMATION, $date, OrderItem::TYPE_FLOWER_STEM, 9);
        $this->orderWithItem(Order::STATUS_CANCELLED, $date, OrderItem::TYPE_DIY, 12);

        $this->get(route('admin.bouquet-capacity.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('12 bouquets')
            ->assertSee('20')
            ->assertSee('8');

        $this->put(route('admin.bouquet-capacity.overrides.update', $override), [
            'capacity_date' => $date,
            'capacity' => 11,
        ])->assertSessionHasErrors('capacity');
        $this->assertDatabaseHas('daily_bouquet_capacities', [
            'id' => $override->id,
            'capacity' => 20,
        ]);

        $this->put(route('admin.bouquet-capacity.overrides.update', $override), [
            'capacity_date' => $date,
            'capacity' => 12,
        ])->assertRedirect(route('admin.bouquet-capacity.index'));
    }

    public function test_default_capacity_reduction_checks_only_future_dates_without_overrides(): void
    {
        $this->actingAs($this->admin());
        $defaultDate = now()->addDays(5)->toDateString();
        $overriddenDate = now()->addDays(6)->toDateString();
        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 20]);

        $this->orderWithItem(Order::STATUS_CONFIRMED, $defaultDate, OrderItem::TYPE_READY_MADE, 6);
        $this->orderWithItem(Order::STATUS_CONFIRMED, $overriddenDate, OrderItem::TYPE_DIY, 9);
        DailyBouquetCapacity::create([
            'capacity_date' => $overriddenDate,
            'capacity' => 12,
        ]);

        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 5])
            ->assertSessionHasErrors('default_capacity');
        $this->assertDatabaseHas('bouquet_capacity_settings', [
            'setting_key' => BouquetCapacitySetting::KEY_DEFAULT,
            'default_capacity' => 20,
        ]);

        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 6])
            ->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->assertDatabaseHas('bouquet_capacity_settings', [
            'setting_key' => BouquetCapacitySetting::KEY_DEFAULT,
            'default_capacity' => 6,
        ]);
    }

    public function test_override_cannot_be_removed_if_default_fallback_is_unset_or_below_current_usage(): void
    {
        $this->actingAs($this->admin());
        $date = now()->addDays(4)->toDateString();
        $this->orderWithItem(Order::STATUS_CONFIRMED, $date, OrderItem::TYPE_DIY, 4);
        $override = DailyBouquetCapacity::create([
            'capacity_date' => $date,
            'capacity' => 5,
        ]);

        $this->delete(route('admin.bouquet-capacity.overrides.destroy', $override))
            ->assertSessionHasErrors('capacity');
        $this->assertDatabaseHas('daily_bouquet_capacities', ['id' => $override->id]);

        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 3])
            ->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->delete(route('admin.bouquet-capacity.overrides.destroy', $override))
            ->assertSessionHasErrors('capacity');
        $this->assertDatabaseHas('daily_bouquet_capacities', ['id' => $override->id]);
        $this->put(route('admin.bouquet-capacity.default.update'), ['default_capacity' => 4])
            ->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->delete(route('admin.bouquet-capacity.overrides.destroy', $override))
            ->assertRedirect(route('admin.bouquet-capacity.index'));
        $this->assertDatabaseMissing('daily_bouquet_capacities', ['id' => $override->id]);
    }

    public function test_capacity_routes_are_protected_by_admin_authorization(): void
    {
        $override = DailyBouquetCapacity::create([
            'capacity_date' => now()->addDay()->toDateString(),
            'capacity' => 5,
        ]);
        $this->get(route('admin.bouquet-capacity.index'))->assertRedirect(route('login'));
        $this->get(route('admin.bouquet-capacity.overrides.edit', $override))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.bouquet-capacity.index'))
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

    private function orderWithItem(string $status, string $date, string $type, int $quantity): Order
    {
        $order = Order::create([
            'order_code' => 'CAP-'.Str::upper(Str::random(10)),
            'customer_name' => 'Capacity Test Guest',
            'whatsapp_number' => '08123456789',
            'pickup_date' => $date,
            'pickup_time' => '13:00:00',
            'subtotal' => 20,
            'total' => 20,
            'status' => $status,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'item_type' => $type,
            'item_name' => 'Capacity test item',
            'quantity' => $quantity,
            'unit_price' => 2,
            'subtotal' => $quantity * 2,
        ]);

        return $order;
    }
}
