<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiyAdditionalPricingTier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiyAdditionalPricingController extends Controller
{
    public function index(): View
    {
        return view('admin.diy-additional-pricing.index', [
            'tiers' => DiyAdditionalPricingTier::query()
                ->orderBy('maximum_stem_count')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.diy-additional-pricing.form', [
            'tier' => null,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        DiyAdditionalPricingTier::create($validated);

        return redirect()
            ->route('admin.diy-additional-pricing.index')
            ->with('success', 'DIY additional pricing tier created successfully.');
    }

    public function edit(DiyAdditionalPricingTier $tier): View
    {
        return view('admin.diy-additional-pricing.form', [
            'tier' => $tier,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, DiyAdditionalPricingTier $tier): RedirectResponse
    {
        $validated = $request->validate($this->rules($tier));
        $tier->update($validated);

        return redirect()
            ->route('admin.diy-additional-pricing.index')
            ->with('success', 'DIY additional pricing tier updated successfully.');
    }

    public function destroy(DiyAdditionalPricingTier $tier): RedirectResponse
    {
        $tier->delete();

        return redirect()
            ->route('admin.diy-additional-pricing.index')
            ->with('success', 'DIY additional pricing tier deleted successfully.');
    }

    private function rules(?DiyAdditionalPricingTier $tier = null): array
    {
        return [
            'maximum_stem_count' => [
                'required',
                'integer',
                'min:1',
                'max:4294967295',
                Rule::unique('diy_additional_pricing_tiers', 'maximum_stem_count')->ignore($tier?->getKey()),
            ],
            'additional_fee' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }
}
