<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Flower;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\ProductIngredient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $search = trim($filters['search'] ?? '');

        $products = Product::query()
            ->withCount(['ingredients', 'orderItems'])
            ->with('occasions:id,name,slug')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'filters' => [
                'search' => $search,
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => null,
            'flowers' => Flower::active()->orderBy('name')->get(['id', 'name']),
            'occasions' => Occasion::active()->orderBy('name')->get(['id', 'name']),
            'selectedOccasionIds' => [],
            'colors' => Product::COLORS,
            'ingredientRows' => [['flower_id' => '', 'stems_required' => 1]],
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedProductData($request, creating: true);
        $imagePath = $request->file('image')?->store('products', 'public');

        try {
            $product = DB::transaction(function () use ($validated, $imagePath): Product {
                $product = Product::create([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'price' => $validated['price'],
                    'image' => $imagePath,
                    'is_active' => $validated['is_active'],
                    'primary_color' => $validated['primary_color'],
                    'secondary_colors' => $validated['secondary_colors'] ?? [],
                ]);

                $this->syncIngredients($product, $validated['ingredients']);
                $this->syncOccasions($product, $validated['occasion_ids'] ?? []);

                return $product;
            });
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.show', $product)
            ->with('success', 'Ready-made bouquet product created successfully.');
    }

    public function show(Product $product): View
    {
        $product->load([
            'ingredients' => fn ($query) => $query->with('flower')->orderBy('id'),
            'occasions:id,name,slug',
        ]);

        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        $product->load(['ingredients.flower']);
        $existingFlowerIds = $product->ingredients->pluck('flower_id');
        $product->load('occasions:id,name,slug');
        $existingOccasionIds = $product->occasions->pluck('id');

        return view('admin.products.form', [
            'product' => $product,
            'flowers' => Flower::query()
                ->where(function ($query) use ($existingFlowerIds) {
                    $query->active()->orWhereIn('id', $existingFlowerIds);
                })
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
            'occasions' => Occasion::query()
                ->where(function ($query) use ($existingOccasionIds) {
                    $query->active()->orWhereIn('id', $existingOccasionIds);
                })
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
            'selectedOccasionIds' => $existingOccasionIds->map(fn ($id) => (string) $id)->all(),
            'colors' => Product::COLORS,
            'ingredientRows' => $product->ingredients->map(fn (ProductIngredient $ingredient) => [
                'flower_id' => $ingredient->flower_id,
                'stems_required' => $ingredient->stems_required,
            ])->values(),
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validatedProductData($request, creating: false);
        $newImagePath = $request->file('image')?->store('products', 'public');
        $previousImagePath = $product->image;
        $removeImage = $newImagePath === null && $request->boolean('remove_image');
        $imagePath = $newImagePath ?? ($removeImage ? null : $previousImagePath);

        try {
            DB::transaction(function () use ($validated, $product, $imagePath): void {
                $lockedProduct = Product::query()
                    ->whereKey($product->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedProduct->update([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'price' => $validated['price'],
                    'image' => $imagePath,
                    'is_active' => $validated['is_active'],
                    'primary_color' => $validated['primary_color'] ?? $lockedProduct->primary_color,
                    'secondary_colors' => array_key_exists('secondary_colors_present', $validated)
                        ? ($validated['secondary_colors'] ?? [])
                        : ($lockedProduct->secondary_colors ?? []),
                ]);

                if (array_key_exists('ingredients', $validated)) {
                    $this->syncIngredients($lockedProduct, $validated['ingredients']);
                }
                if (array_key_exists('occasion_ids_present', $validated)) {
                    $this->syncOccasions($lockedProduct, $validated['occasion_ids'] ?? []);
                }
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($previousImagePath !== null && $imagePath !== $previousImagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return redirect()
            ->route('admin.products.show', $product)
            ->with('success', 'Product details and bouquet composition updated successfully.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->is_active = ! $product->is_active;
        $product->save();

        return redirect()
            ->route('admin.products.index')
            ->with('success', $product->is_active
                ? 'Product activated successfully.'
                : 'Product deactivated and unavailable for future orders.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($product): bool {
            $product = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->orderItems()->exists()) {
                return false;
            }

            $product->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->route('admin.products.index')
                ->with('error', 'This product has historical order references and cannot be deleted. Deactivate it instead.');
        }

        if ($product->image !== null) {
            Storage::disk('public')->delete($product->image);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    private function validatedProductData(Request $request, bool $creating): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'primary_color' => [$creating ? 'required' : 'nullable', 'string', Rule::in(array_keys(Product::COLORS))],
            'secondary_colors' => ['nullable', 'array', 'max:'.count(Product::COLORS)],
            'secondary_colors.*' => ['string', 'distinct', Rule::in(array_keys(Product::COLORS)), 'different:primary_color'],
            'occasion_ids_present' => ['sometimes', 'boolean'],
            'secondary_colors_present' => ['sometimes', 'boolean'],
            'occasion_ids' => ['nullable', 'array'],
            'occasion_ids.*' => ['integer', 'distinct', 'exists:occasions,id'],
            'ingredients' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'ingredients.*.flower_id' => ['required', 'integer', 'distinct', 'exists:flowers,id'],
            'ingredients.*.stems_required' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ], [
            'ingredients.min' => 'A ready-made bouquet must contain at least one flower variety.',
            'ingredients.*.flower_id.distinct' => 'Each flower can only appear once in the composition.',
            'ingredients.*.stems_required.min' => 'Each ingredient must require at least one stem per bouquet.',
        ]);
    }

    private function syncOccasions(Product $product, array $occasionIds): void
    {
        $occasionIds = collect($occasionIds)->map(fn ($id) => (int) $id)->unique()->sort()->values();
        $selectedOccasions = Occasion::query()
            ->whereIn('id', $occasionIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $existingIds = $product->occasions()
            ->lockForUpdate()
            ->pluck('occasions.id')
            ->map(fn ($id) => (int) $id);

        foreach ($occasionIds as $index => $occasionId) {
            $occasion = $selectedOccasions->get($occasionId);
            if ($occasion === null) {
                throw ValidationException::withMessages([
                    "occasion_ids.{$index}" => 'A selected occasion no longer exists.',
                ]);
            }

            if (! $occasion->is_active && ! $existingIds->contains($occasionId)) {
                throw ValidationException::withMessages([
                    "occasion_ids.{$index}" => 'Inactive occasions cannot be assigned to new products.',
                ]);
            }
        }

        $product->occasions()->sync($occasionIds->all());
    }

    private function syncIngredients(Product $product, array $ingredients): void
    {
        $flowerIds = collect($ingredients)->pluck('flower_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
        $flowers = Flower::query()
            ->whereIn('id', $flowerIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $existing = $product->ingredients()
            ->lockForUpdate()
            ->get()
            ->keyBy('flower_id');
        $submittedIds = [];

        foreach ($ingredients as $index => $ingredient) {
            $flowerId = (int) $ingredient['flower_id'];
            $stemsRequired = (int) $ingredient['stems_required'];
            $flower = $flowers->get($flowerId);

            if ($flower === null) {
                throw ValidationException::withMessages([
                    "ingredients.{$index}.flower_id" => 'The selected flower no longer exists.',
                ]);
            }

            $previous = $existing->get($flowerId);
            if (! $flower->is_active) {
                if ($previous !== null && $previous->stems_required === $stemsRequired) {
                    $submittedIds[] = $flowerId;
                    continue;
                }

                throw ValidationException::withMessages([
                    "ingredients.{$index}.flower_id" => 'Inactive flowers cannot be added or changed in a bouquet composition.',
                ]);
            }

            if ($previous === null) {
                ProductIngredient::create([
                    'product_id' => $product->getKey(),
                    'flower_id' => $flowerId,
                    'stems_required' => $stemsRequired,
                ]);
            } elseif ($previous->stems_required !== $stemsRequired) {
                $previous->update(['stems_required' => $stemsRequired]);
            }

            $submittedIds[] = $flowerId;
        }

        $product->ingredients()
            ->whereNotIn('flower_id', $submittedIds)
            ->delete();
    }
}
