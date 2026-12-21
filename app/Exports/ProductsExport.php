<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        return Product::with(['category', 'unit', 'altUnit', 'productStocks'])->get();
    }

    public function map($product): array
    {
        return [
            $product->name,
            $product->sku,
            $product->category->name ?? '',
            $product->unit->name ?? '',
            $product->buy_price,
            $product->sell_price,
            $product->productStocks->sum('qty') ?? 0,
            $product->min_stock ?? 0,
            $product->altUnit->name ?? '',
            $product->conversion_rate ?? '',
            $product->alt_buy_price ?? '',
            $product->alt_sell_price ?? '',
        ];
    }

    public function headings(): array
    {
        return [
            'Nama Produk',
            'SKU',
            'Kategori',
            'Satuan',
            'Harga Beli',
            'Harga Jual',
            'Stok Saat Ini',
            'Batas Min Stok',
            'Satuan Grosir',
            'Konversi',
            'Harga Beli Grosir',
            'Harga Jual Grosir'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['argb' => 'FF3B82F6']]],
        ];
    }
}
