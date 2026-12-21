<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomerTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        return [
            ['3501000000000000', 'Budi Santoso', '081234567890', 'budi@example.com', 'Jl. Merdeka No. 123', 'Pelanggan VIP'],
            ['', 'Siti Aminah', '081987654321', '', 'Pasar Baru', 'Langganan Pakan Ayam']
        ];
    }

    public function headings(): array
    {
        return [
            'NIK',
            'Nama Pelanggan (*Wajib)',
            'No. HP',
            'Email',
            'Alamat',
            'Catatan'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1    => ['font' => ['bold' => true]],
        ];
    }
}
