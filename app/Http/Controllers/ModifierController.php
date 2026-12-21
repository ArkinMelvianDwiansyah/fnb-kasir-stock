<?php

namespace App\Http\Controllers;

use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Models\Store;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModifierController extends Controller
{
    public function index(Request $request)
    {
        $storeId = $this->resolveStoreId($request);

        $modifierGroups = ModifierGroup::where('store_id', $storeId)
            ->with(['options', 'products:id,name'])
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $products = Product::select(['id', 'name', 'sku'])
            ->orderBy('name')
            ->get();

        return view('modifiers.index', compact('modifierGroups', 'products'));
    }

    public function store(Request $request)
    {
        $storeId = $this->resolveStoreId($request);
        $validated = $this->validateModifierGroup($request);

        $group = DB::transaction(function () use ($validated, $storeId) {
            $group = ModifierGroup::create([
                'store_id' => $storeId,
                'name' => trim($validated['name']),
                'selection_type' => $validated['selection_type'],
                'is_required' => (bool) ($validated['is_required'] ?? false),
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]);

            foreach ($validated['options'] as $idx => $opt) {
                $group->options()->create([
                    'name' => trim($opt['name']),
                    'price_delta' => max(0, (float) ($opt['price_delta'] ?? 0)),
                    'is_active' => array_key_exists('is_active', $opt) ? (bool) $opt['is_active'] : true,
                    'sort_order' => $idx + 1,
                ]);
            }

            if (array_key_exists('product_ids', $validated)) {
                $group->products()->sync($validated['product_ids'] ?? []);
            }

            return $group;
        });

        ActivityLogger::log('modifier.create', "Menambahkan grup varian/topping '{$group->name}'", $group);

        return redirect()->route('modifiers.index')->with('success', "Grup varian '{$group->name}' berhasil ditambahkan.");
    }

    public function update(Request $request, ModifierGroup $modifierGroup)
    {
        $this->authorizeStore($request, $modifierGroup);
        $validated = $this->validateModifierGroup($request);

        DB::transaction(function () use ($validated, $modifierGroup) {
            $modifierGroup->update([
                'name' => trim($validated['name']),
                'selection_type' => $validated['selection_type'],
                'is_required' => (bool) ($validated['is_required'] ?? false),
                'sort_order' => (int) ($validated['sort_order'] ?? $modifierGroup->sort_order),
            ]);

            $keptIds = [];
            foreach ($validated['options'] as $idx => $opt) {
                $optId = ! empty($opt['id']) ? (int) $opt['id'] : null;
                if ($optId) {
                    $existing = ModifierOption::where('id', $optId)
                        ->where('modifier_group_id', $modifierGroup->id)
                        ->first();
                    if ($existing) {
                        $existing->update([
                            'name' => trim($opt['name']),
                            'price_delta' => max(0, (float) ($opt['price_delta'] ?? 0)),
                            'is_active' => array_key_exists('is_active', $opt) ? (bool) $opt['is_active'] : true,
                            'sort_order' => $idx + 1,
                        ]);
                        $keptIds[] = $existing->id;
                        continue;
                    }
                }

                $created = $modifierGroup->options()->create([
                    'name' => trim($opt['name']),
                    'price_delta' => max(0, (float) ($opt['price_delta'] ?? 0)),
                    'is_active' => array_key_exists('is_active', $opt) ? (bool) $opt['is_active'] : true,
                    'sort_order' => $idx + 1,
                ]);
                $keptIds[] = $created->id;
            }

            $modifierGroup->options()->whereNotIn('id', $keptIds)->delete();

            if (array_key_exists('product_ids', $validated)) {
                $modifierGroup->products()->sync($validated['product_ids'] ?? []);
            }
        });

        ActivityLogger::log('modifier.update', "Memperbarui grup varian/topping '{$modifierGroup->name}'", $modifierGroup);

        return redirect()->route('modifiers.index')->with('success', "Grup varian '{$modifierGroup->name}' berhasil diperbarui.");
    }

    public function destroy(Request $request, ModifierGroup $modifierGroup)
    {
        $this->authorizeStore($request, $modifierGroup);
        $name = $modifierGroup->name;
        $modifierGroup->delete();

        ActivityLogger::log('modifier.delete', "Menghapus grup varian/topping '{$name}'", $modifierGroup);

        return redirect()->route('modifiers.index')->with('success', "Grup varian '{$name}' berhasil dihapus.");
    }

    private function validateModifierGroup(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:80',
            'selection_type' => 'required|string|in:single,multiple',
            'is_required' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'options' => 'required|array|min:1',
            'options.*.id' => 'nullable|integer',
            'options.*.name' => 'required|string|max:80',
            'options.*.price_delta' => 'nullable|numeric|min:0',
            'options.*.is_active' => 'nullable|boolean',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
        ]);
    }

    private function resolveStoreId(Request $request): int
    {
        return (int) ($request->user()->store_id ?? (Store::first()->id ?? 1));
    }

    private function authorizeStore(Request $request, ModifierGroup $modifierGroup): void
    {
        $userStoreId = $this->resolveStoreId($request);
        if ($modifierGroup->store_id != $userStoreId && ! $request->user()->hasRole('Owner')) {
            abort(403, 'Unauthorized access to modifier group.');
        }
    }
}
