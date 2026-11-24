<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Flower;
use App\Models\InventoryAdjustment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryAdjustmentController extends Controller
{
    private const REASONS = [
        'New stock received',
        'Wilted flowers',
        'Damaged flowers',
        'Used for other purposes',
        'Stock correction',
        'Other',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'flower_id' => ['nullable', 'integer', 'exists:flowers,id'],
            'adjustment_type' => ['nullable', Rule::in([
                InventoryAdjustment::TYPE_ADDITION,
                InventoryAdjustment::TYPE_REDUCTION,
            ])],
        ]);
        $search = trim($filters['search'] ?? '');

        $adjustments = InventoryAdjustment::query()
            ->with('flower:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reason', 'like', '%'.$search.'%')
                        ->orWhere('notes', 'like', '%'.$search.'%')
                        ->orWhereHas('flower', fn ($flowerQuery) => $flowerQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['flower_id'] ?? null, fn ($query, $flowerId) => $query->where('flower_id', $flowerId))
            ->when($filters['adjustment_type'] ?? null, fn ($query, $type) => $query->where('adjustment_type', $type))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.inventory-adjustments.index', [
            'adjustments' => $adjustments,
            'flowers' => Flower::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'flower_id' => $filters['flower_id'] ?? '',
                'adjustment_type' => $filters['adjustment_type'] ?? '',
            ],
        ]);
    }

    public function create(Flower $flower): View
    {
        return view('admin.flowers.adjust-stock', [
            'flower' => $flower,
            'reasons' => self::REASONS,
        ]);
    }

    public function store(Request $request, Flower $flower): RedirectResponse
    {
        $validated = $request->validate([
            'adjustment_type' => ['required', Rule::in([
                InventoryAdjustment::TYPE_ADDITION,
                InventoryAdjustment::TYPE_REDUCTION,
            ])],
            'quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'reason' => ['required', Rule::in(self::REASONS)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $result = DB::transaction(function () use ($flower, $validated): string {
            $lockedFlower = Flower::query()
                ->whereKey($flower->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $validated['adjustment_type'] === InventoryAdjustment::TYPE_REDUCTION
                && $validated['quantity'] > $lockedFlower->stock
            ) {
                return 'insufficient_stock';
            }

            if (
                $validated['adjustment_type'] === InventoryAdjustment::TYPE_ADDITION
                && $validated['quantity'] > 4294967295 - $lockedFlower->stock
            ) {
                return 'stock_limit';
            }

            $lockedFlower->stock += $validated['adjustment_type'] === InventoryAdjustment::TYPE_ADDITION
                ? $validated['quantity']
                : -$validated['quantity'];
            $lockedFlower->save();

            InventoryAdjustment::create([
                'flower_id' => $lockedFlower->id,
                'adjustment_type' => $validated['adjustment_type'],
                'quantity' => $validated['quantity'],
                'reason' => $validated['reason'],
                'notes' => $validated['notes'] ?? null,
            ]);

            return 'success';
        });

        if ($result === 'insufficient_stock') {
            return back()
                ->withInput()
                ->withErrors(['quantity' => 'The reduction exceeds the current stock. Stock cannot become negative.']);
        }

        if ($result === 'stock_limit') {
            return back()
                ->withInput()
                ->withErrors(['quantity' => 'This addition exceeds the maximum supported stock quantity.']);
        }

        return redirect()
            ->route('admin.flowers.show', $flower)
            ->with('success', 'Stock adjusted and adjustment history recorded successfully.');
    }
}
