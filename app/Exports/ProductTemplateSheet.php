<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductTemplateSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        return collect([
            [
                'Nama Produk' => 'Pelet Lele Super',
                'SKU' => 'PLT-001',
                'Kategori' => 'Pakan Ikan',
                'Satuan' => 'Sack',
                'Harga Beli' => 45000,
                'Harga Jual' => 55000,
                'Stok Awal' => 100,
                'Batas Min Stok' => 10,
                'Satuan Grosir' => '',
                'Konversi' => '',
                'Harga Beli Grosir' => '',
                'Harga Jual Grosir' => '',
            ],
            [
                'Nama Produk' => 'Pakan Ayam Pedaging',
                'SKU' => 'PAK-002',
                'Kategori' => 'Pakan Ayam',
                'Satuan' => 'Pcs',
                'Harga Beli' => 12000,
                'Harga Jual' => 15000,
                'Stok Awal' => 50.5,
                'Batas Min Stok' => 5,
                'Satuan Grosir' => 'Dus',
                'Konversi' => 12,
                'Harga Beli Grosir' => 140000,
                'Harga Jual Grosir' => 170000,
            ],
        ]);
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
            'Stok Awal',
            'Batas Min Stok',
            'Satuan Grosir',
            'Konversi',
            'Harga Beli Grosir',
            'Harga Jual Grosir'
        ];
    }

    public function title(): string
    {
        return 'Data Produk';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['argb' => 'FF10B981']]],
        ];
    }
}
