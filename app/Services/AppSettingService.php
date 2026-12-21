<?php

namespace App\Services;

use App\Models\Setting;

class AppSettingService
{
    public static function getTaxDiscountConfig(): array
    {
        $defaults = self::defaultTaxDiscount();

        try {
            $rows = Setting::where('group', 'tax_discount')->get()->keyBy('key');
        } catch (\Throwable $e) {
            return $defaults;
        }

        $enabledRaw = $rows->get('tax_enabled')?->value ?? ($defaults['tax_enabled'] ? '1' : '0');

        return [
            'tax_enabled' => filter_var($enabledRaw, FILTER_VALIDATE_BOOLEAN),
            'tax_name' => trim((string) ($rows->get('tax_name')?->value ?? $defaults['tax_name'])) ?: 'PPN',
            'tax_rate' => max(0.0, min(100.0, (float) ($rows->get('tax_rate')?->value ?? $defaults['tax_rate']))),
            'max_discount_percent' => max(0.0, min(100.0, (float) ($rows->get('max_discount_percent')?->value ?? $defaults['max_discount_percent']))),
        ];
    }

    public static function updateTaxDiscountConfig(array $data): array
    {
        $entries = [
            'tax_enabled' => ['value' => !empty($data['tax_enabled']) ? '1' : '0', 'type' => 'boolean', 'desc' => 'Aktifkan pajak transaksi POS'],
            'tax_name' => ['value' => trim((string) ($data['tax_name'] ?? 'PPN')) ?: 'PPN', 'type' => 'string', 'desc' => 'Label pajak pada struk dan POS'],
            'tax_rate' => ['value' => (string) round((float) ($data['tax_rate'] ?? 0), 2), 'type' => 'string', 'desc' => 'Persentase pajak (%)'],
            'max_discount_percent' => ['value' => (string) round((float) ($data['max_discount_percent'] ?? 100), 2), 'type' => 'string', 'desc' => 'Batas maksimal diskon (%) oleh kasir'],
        ];

        foreach ($entries as $key => $meta) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $meta['value'],
                    'group' => 'tax_discount',
                    'type' => $meta['type'],
                    'description' => $meta['desc'],
                ]
            );
        }

        return self::getTaxDiscountConfig();
    }

    private static function defaultTaxDiscount(): array
    {
        return [
            'tax_enabled' => false,
            'tax_name' => 'PPN',
            'tax_rate' => 11.0,
            'max_discount_percent' => 100.0,
        ];
    }
}
