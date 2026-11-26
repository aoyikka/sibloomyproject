<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BouquetCapacitySetting;
use App\Models\DailyBouquetCapacity;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BouquetCapacityController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);
        $date = $validated['date'] ?? '';
        $defaultSetting = BouquetCapacitySetting::query()->find(BouquetCapacitySetting::KEY_DEFAULT);

        $overrides = DailyBouquetCapacity::query()
            ->when($date !== '', fn ($query) => $query->whereDate('capacity_date', $date))
            ->orderBy('capacity_date')
            ->paginate(15)
            ->withQueryString();
        $usageByDate = $this->usageForDates(
            $overrides->getCollection()
                ->map(fn (DailyBouquetCapacity $override) => $override->capacity_date->toDateString())
                ->all()
        );

        $overrides->getCollection()->transform(function (DailyBouquetCapacity $override) use ($usageByDate): DailyBouquetCapacity {
            $used = $usageByDate[$override->capacity_date->toDateString()] ?? 0;
            $override->setAttribute('used_capacity', $used);
            $override->setAttribute('remaining_capacity', $override->capacity - $used);

            return $override;
        });

        return view('admin.bouquet-capacity.index', [
            'defaultSetting' => $defaultSetting,
            'overrides' => $overrides,
            'date' => $date,
        ]);
    }

    public function updateDefault(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_capacity' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ]);
        $capacity = (int) $validated['default_capacity'];

        DB::transaction(function () use ($capacity): void {
            DB::table('bouquet_capacity_settings')->insertOrIgnore([
                'setting_key' => BouquetCapacitySetting::KEY_DEFAULT,
                'default_capacity' => $capacity,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $setting = BouquetCapacitySetting::query()
                ->whereKey(BouquetCapacitySetting::KEY_DEFAULT)
                ->lockForUpdate()
                ->firstOrFail();

            $orders = Order::query()
                ->whereDate('pickup_date', '>=', today())
                ->whereIn('status', $this->capacityStatuses())
                ->whereNotIn('pickup_date', DailyBouquetCapacity::query()->select('capacity_date'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'pickup_date']);
            $usageByDate = $this->usageForDates(
                $orders->pluck('pickup_date')
                    ->map(fn ($pickupDate) => Carbon::parse($pickupDate)->toDateString())
                    ->unique()
                    ->values()
                    ->all()
            );

            foreach ($usageByDate as $date => $used) {
                if ($used > $capacity) {
                    throw ValidationException::withMessages([
                        'default_capacity' => "The default capacity cannot be reduced below {$used} bouquets already used on {$date}.",
                    ]);
                }
            }

            $setting->default_capacity = $capacity;
            $setting->save();
        });

        return redirect()
            ->route('admin.bouquet-capacity.index')
            ->with('success', 'Default daily bouquet capacity saved successfully.');
    }

    public function create(): View
    {
        return view('admin.bouquet-capacity.form', [
            'override' => null,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'capacity_date' => ['required', 'date'],
            'capacity' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ]);

        DB::transaction(function () use ($validated): void {
            $date = Carbon::parse($validated['capacity_date'])->toDateString();
            $this->lockOrdersForDate($date);

            $duplicate = DailyBouquetCapacity::query()
                ->whereDate('capacity_date', $date)
                ->lockForUpdate()
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'capacity_date' => 'A capacity override already exists for this date.',
                ]);
            }

            $this->ensureCapacityCoversUsage($date, (int) $validated['capacity']);
            DailyBouquetCapacity::create([
                'capacity_date' => $date,
                'capacity' => $validated['capacity'],
            ]);
        });

        return redirect()
            ->route('admin.bouquet-capacity.index')
            ->with('success', 'Date-specific capacity override created successfully.');
    }

    public function edit(DailyBouquetCapacity $dailyBouquetCapacity): View
    {
        return view('admin.bouquet-capacity.form', [
            'override' => $dailyBouquetCapacity,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, DailyBouquetCapacity $dailyBouquetCapacity): RedirectResponse
    {
        $validated = $request->validate([
            'capacity_date' => [
                'required',
                'date',
                Rule::unique('daily_bouquet_capacities', 'capacity_date')->ignore($dailyBouquetCapacity->getKey()),
            ],
            'capacity' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ]);

        DB::transaction(function () use ($validated, $dailyBouquetCapacity): void {
            $override = DailyBouquetCapacity::query()
                ->whereKey($dailyBouquetCapacity->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $newDate = Carbon::parse($validated['capacity_date'])->toDateString();

            $datesToLock = collect([$override->capacity_date->toDateString(), $newDate])->unique()->sort()->values();
            foreach ($datesToLock as $date) {
                $this->lockOrdersForDate($date);
            }

            $oldDate = $override->capacity_date->toDateString();
            if ($oldDate !== $newDate) {
                $this->ensureDefaultCoversUsage($oldDate);
            }
            $this->ensureCapacityCoversUsage($newDate, (int) $validated['capacity']);

            $override->capacity_date = $newDate;
            $override->capacity = $validated['capacity'];
            $override->save();
        });

        return redirect()
            ->route('admin.bouquet-capacity.index')
            ->with('success', 'Date-specific capacity override updated successfully.');
    }

    public function destroy(DailyBouquetCapacity $dailyBouquetCapacity): RedirectResponse
    {
        DB::transaction(function () use ($dailyBouquetCapacity): void {
            $override = DailyBouquetCapacity::query()
                ->whereKey($dailyBouquetCapacity->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $date = $override->capacity_date->toDateString();
            $this->lockOrdersForDate($date);
            $this->ensureDefaultCoversUsage($date);

            $override->delete();
        });

        return redirect()
            ->route('admin.bouquet-capacity.index')
            ->with('success', 'Override removed. This date now uses the configured default capacity.');
    }

    private function capacityStatuses(): array
    {
        return [
            Order::STATUS_PENDING_CONFIRMATION,
            Order::STATUS_CONFIRMED,
            Order::STATUS_PROCESSING,
            Order::STATUS_READY_FOR_PICKUP,
            Order::STATUS_COMPLETED,
        ];
    }

    private function lockOrdersForDate(string $date): void
    {
        Order::query()
            ->whereDate('pickup_date', $date)
            ->whereIn('status', $this->capacityStatuses())
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);
    }

    private function ensureCapacityCoversUsage(string $date, int $capacity): void
    {
        $used = $this->usedCapacityForDate($date);
        if ($capacity < $used) {
            throw ValidationException::withMessages([
                'capacity' => "Capacity for {$date} cannot be lower than the {$used} bouquets already booked.",
            ]);
        }
    }

    private function ensureDefaultCoversUsage(string $date): void
    {
        $used = $this->usedCapacityForDate($date);
        $default = BouquetCapacitySetting::query()
            ->whereKey(BouquetCapacitySetting::KEY_DEFAULT)
            ->lockForUpdate()
            ->first();

        if ($used > 0 && ($default === null || $default->default_capacity < $used)) {
            throw ValidationException::withMessages([
                'capacity' => 'This override cannot be removed or moved because the default capacity is unset or below the bouquets already booked for this date.',
            ]);
        }
    }

    private function usedCapacityForDate(string $date): int
    {
        return (int) DB::table('orders')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->whereDate('orders.pickup_date', $date)
            ->whereIn('orders.status', $this->capacityStatuses())
            ->whereIn('order_items.item_type', [
                OrderItem::TYPE_READY_MADE,
                OrderItem::TYPE_DIY,
            ])
            ->sum('order_items.quantity');
    }

    private function usageForDates(array $dates): array
    {
        if ($dates === []) {
            return [];
        }

        return DB::table('orders')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.pickup_date', $dates)
            ->whereIn('orders.status', $this->capacityStatuses())
            ->whereIn('order_items.item_type', [
                OrderItem::TYPE_READY_MADE,
                OrderItem::TYPE_DIY,
            ])
            ->select('orders.pickup_date')
            ->selectRaw('SUM(order_items.quantity) as used_capacity')
            ->groupBy('orders.pickup_date')
            ->pluck('used_capacity', 'orders.pickup_date')
            ->map(fn ($used) => (int) $used)
            ->all();
    }
}
