<?php

namespace App\Exports;

use App\Models\Customer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomersExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        return Customer::orderBy('name', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'ID SISTEM (JANGAN DIUBAH)',
            'NIK',
            'Nama Pelanggan',
            'No. HP',
            'Email',
            'Alamat',
            'Catatan',
            'Status Aktif (1/0)'
        ];
    }

    public function map($customer): array
    {
        return [
            $customer->id,
            $customer->nik,
            $customer->name,
            $customer->phone,
            $customer->email,
            $customer->address,
            $customer->notes,
            $customer->is_active ? 1 : 0
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1    => ['font' => ['bold' => true]],
        ];
    }
}
