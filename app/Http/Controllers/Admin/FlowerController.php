<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Flower;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class FlowerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'stock_status' => ['nullable', Rule::in(['low_stock', 'available', 'out_of_stock'])],
        ]);
        $search = trim($filters['search'] ?? '');

        $flowers = Flower::query()
            ->with('category:id,name')
            ->withCount(['productIngredients', 'orderItemComponents', 'inventoryAdjustments'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->when($filters['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when(($filters['stock_status'] ?? null) === 'low_stock', function ($query) {
                $query->where('stock', '>', 0)->where('stock', '<=', Flower::LOW_STOCK_THRESHOLD);
            })
            ->when(($filters['stock_status'] ?? null) === 'available', fn ($query) => $query->where('stock', '>', Flower::LOW_STOCK_THRESHOLD))
            ->when(($filters['stock_status'] ?? null) === 'out_of_stock', fn ($query) => $query->where('stock', 0))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.flowers.index', [
            'flowers' => $flowers,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category_id' => $filters['category_id'] ?? '',
                'stock_status' => $filters['stock_status'] ?? '',
            ],
            'lowStockThreshold' => Flower::LOW_STOCK_THRESHOLD,
        ]);
    }

    public function create(): View
    {
        return view('admin.flowers.form', [
            'flower' => null,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'price_per_stem' => ['required', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'initial_stock' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'is_active' => ['required', 'boolean'],
        ]);

        $imagePath = $this->storeFlowerImage($request);

        try {
            Flower::create([
                'name' => $validated['name'],
                'category_id' => $validated['category_id'],
                'description' => $validated['description'] ?? null,
                'image' => $imagePath,
                'price_per_stem' => $validated['price_per_stem'],
                'stock' => $validated['initial_stock'],
                'is_active' => $validated['is_active'],
            ]);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.flowers.index')
            ->with('success', 'Flower created successfully.');
    }

    public function show(Flower $flower): View
    {
        $flower->load([
            'category:id,name',
            'inventoryAdjustments' => fn ($query) => $query->latest()->limit(10),
        ]);

        return view('admin.flowers.show', [
            'flower' => $flower,
            'lowStockThreshold' => Flower::LOW_STOCK_THRESHOLD,
        ]);
    }

    public function edit(Flower $flower): View
    {
        return view('admin.flowers.form', [
            'flower' => $flower,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, Flower $flower): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'price_per_stem' => ['required', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'is_active' => ['required', 'boolean'],
        ]);

        $newImagePath = $this->storeFlowerImage($request);
        $removeImage = $newImagePath === null && $request->boolean('remove_image');

        try {
            $previousImagePath = DB::transaction(function () use ($validated, $flower, $newImagePath, $removeImage): ?string {
                $lockedFlower = Flower::query()
                    ->whereKey($flower->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $previousImagePath = $lockedFlower->image;

                $lockedFlower->update([
                    'name' => $validated['name'],
                    'category_id' => $validated['category_id'],
                    'description' => $validated['description'] ?? null,
                    'image' => $newImagePath ?? ($removeImage ? null : $previousImagePath),
                    'price_per_stem' => $validated['price_per_stem'],
                    'is_active' => $validated['is_active'],
                ]);

                return $previousImagePath;
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($previousImagePath !== null && ($newImagePath !== null || $removeImage)) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return redirect()
            ->route('admin.flowers.index')
            ->with('success', 'Flower details updated. Stock was not changed.');
    }

    public function toggleActive(Flower $flower): RedirectResponse
    {
        $flower->is_active = ! $flower->is_active;
        $flower->save();

        return redirect()
            ->route('admin.flowers.index')
            ->with('success', $flower->is_active
                ? 'Flower activated successfully.'
                : 'Flower deactivated. It is no longer available for new compositions or orders.');
    }

    public function destroy(Flower $flower): RedirectResponse
    {
        $deletion = DB::transaction(function () use ($flower): array {
            $lockedFlower = Flower::query()
                ->whereKey($flower->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedFlower->productIngredients()->exists()
                || $lockedFlower->orderItemComponents()->exists()
                || $lockedFlower->inventoryAdjustments()->exists()
            ) {
                return ['deleted' => false, 'image' => null];
            }

            $imagePath = $lockedFlower->image;
            $lockedFlower->delete();

            return ['deleted' => true, 'image' => $imagePath];
        });

        if (! $deletion['deleted']) {
            return redirect()
                ->route('admin.flowers.index')
                ->with('error', 'This flower cannot be deleted because it is referenced by a product, order, or inventory adjustment. Deactivate it instead.');
        }

        if ($deletion['image'] !== null) {
            Storage::disk('public')->delete($deletion['image']);
        }

        return redirect()
            ->route('admin.flowers.index')
            ->with('success', 'Flower deleted successfully.');
    }

    private function storeFlowerImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('flowers', 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The flower image could not be stored. Please try again.');
        }

        return $path;
    }
}
