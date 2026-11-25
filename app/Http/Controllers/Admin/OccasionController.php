<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Occasion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class OccasionController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        $occasions = Occasion::query()
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.occasions.index', compact('occasions', 'search'));
    }

    public function create(): View
    {
        return view('admin.occasions.form', [
            'occasion' => null,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedOccasionData($request);
        $imagePath = $request->file('image')?->store('occasions', 'public');

        try {
            $occasion = Occasion::create([
                ...$validated,
                'image' => $imagePath,
            ]);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.occasions.index')
            ->with('success', 'Occasion created successfully.');
    }

    public function edit(Occasion $occasion): View
    {
        return view('admin.occasions.form', [
            'occasion' => $occasion,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, Occasion $occasion): RedirectResponse
    {
        $validated = $this->validatedOccasionData($request, $occasion);
        $newImagePath = $request->file('image')?->store('occasions', 'public');
        $previousImagePath = $occasion->image;
        $removeImage = $newImagePath === null && $request->boolean('remove_image');
        $imagePath = $newImagePath ?? ($removeImage ? null : $previousImagePath);

        try {
            $occasion->update([
                ...$validated,
                'image' => $imagePath,
            ]);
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
            ->route('admin.occasions.index')
            ->with('success', 'Occasion updated successfully.');
    }

    public function destroy(Occasion $occasion): RedirectResponse
    {
        $imagePath = $occasion->image;

        DB::transaction(function () use ($occasion): void {
            $lockedOccasion = Occasion::query()
                ->whereKey($occasion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOccasion->products()->detach();
            $lockedOccasion->delete();
        });

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()
            ->route('admin.occasions.index')
            ->with('success', 'Occasion deleted. Associated products and their compositions were preserved.');
    }

    private function validatedOccasionData(Request $request, ?Occasion $occasion = null): array
    {
        if (! $request->filled('slug')) {
            $request->merge([
                'slug' => Str::slug((string) $request->input('name', '')),
            ]);
        }

        $uniqueName = Rule::unique('occasions', 'name');
        $uniqueSlug = Rule::unique('occasions', 'slug');
        if ($occasion !== null) {
            $uniqueName->ignore($occasion->getKey());
            $uniqueSlug->ignore($occasion->getKey());
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', $uniqueSlug],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.unique' => 'An occasion with this name already exists.',
            'slug.unique' => 'This slug is already in use. Please choose another one.',
        ]);
    }
}
