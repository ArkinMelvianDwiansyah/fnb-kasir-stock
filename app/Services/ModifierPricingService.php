<?php

namespace App\Services;

use App\Models\Product;
use Exception;

class ModifierPricingService
{
    /**
     * Resolve and validate modifier option IDs for a product entirely on the server.
     *
     * @param  array<int, int|string>  $optionIds
     * @return array{modifiers: array<int, array<string, mixed>>, modifiers_total: float, option_ids: array<int, int>}
     */
    public function resolveForProduct(Product $product, array $optionIds): array
    {
        $cleanIds = collect($optionIds)
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($cleanIds->isEmpty()) {
            return [
                'modifiers' => [],
                'modifiers_total' => 0.0,
                'option_ids' => [],
            ];
        }

        if (! $product->relationLoaded('modifierGroups')) {
            $product->load('modifierGroups.activeOptions');
        }

        $allowedOptions = [];
        foreach ($product->modifierGroups as $group) {
            $options = $group->relationLoaded('activeOptions')
                ? $group->activeOptions
                : $group->activeOptions()->get();

            foreach ($options as $option) {
                $allowedOptions[$option->id] = [
                    'group' => $group,
                    'option' => $option,
                ];
            }
        }

        $selectedByGroup = [];
        $resolved = [];
        $modifiersTotal = 0.0;

        foreach ($cleanIds as $optionId) {
            if (! isset($allowedOptions[$optionId])) {
                throw new Exception("Varian atau topping tidak valid untuk menu {$product->name}.");
            }

            $group = $allowedOptions[$optionId]['group'];
            $option = $allowedOptions[$optionId]['option'];

            $selectedByGroup[$group->id] = ($selectedByGroup[$group->id] ?? 0) + 1;
            if ($group->selection_type === 'single' && $selectedByGroup[$group->id] > 1) {
                throw new Exception("Grup varian '{$group->name}' hanya memperbolehkan 1 pilihan.");
            }

            $priceDelta = (float) $option->price_delta;
            $modifiersTotal += $priceDelta;

            $resolved[] = [
                'group_id' => $group->id,
                'group_name' => $group->name,
                'option_id' => $option->id,
                'option_name' => $option->name,
                'price_delta' => $priceDelta,
                'group_sort' => $group->sort_order,
                'option_sort' => $option->sort_order,
            ];
        }

        usort($resolved, function ($a, $b) {
            return [$a['group_sort'], $a['group_id'], $a['option_sort'], $a['option_id']]
                <=> [$b['group_sort'], $b['group_id'], $b['option_sort'], $b['option_id']];
        });

        $cleanResolved = array_map(fn ($row) => [
            'group_id' => $row['group_id'],
            'group_name' => $row['group_name'],
            'option_id' => $row['option_id'],
            'option_name' => $row['option_name'],
            'price_delta' => $row['price_delta'],
        ], $resolved);

        return [
            'modifiers' => $cleanResolved,
            'modifiers_total' => $modifiersTotal,
            'option_ids' => array_column($cleanResolved, 'option_id'),
        ];
    }

    /**
     * Build a stable signature string for matching identical item configurations across Open Bill updates.
     *
     * @param  array<int, int>  $optionIds
     */
    public function buildItemSignature(int $productId, array $optionIds, ?string $notes): string
    {
        sort($optionIds);
        $normalizedNotes = mb_strtolower(trim((string) $notes));

        return $productId . '|' . implode(',', $optionIds) . '|' . $normalizedNotes;
    }
}
