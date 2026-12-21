<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use App\Models\Category;
use App\Models\Unit;

class ProductInstructionSheet implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        $categories = Category::pluck('name')->implode(', ');
        $units = Unit::pluck('name')->implode(', ');

        return collect([
            ['Kolom' => 'Nama Produk', 'Wajib' => 'Ya', 'Penjelasan' => 'Nama produk (Maks 255 karakter)'],
            ['Kolom' => 'SKU', 'Wajib' => 'Ya', 'Penjelasan' => 'Kode unik produk. Harus unik, tidak boleh sama dengan yang sudah ada di database.'],
            ['Kolom' => 'Kategori', 'Wajib' => 'Ya', 'Penjelasan' => "Harus sama persis dengan salah satu kategori berikut: \n$categories"],
            ['Kolom' => 'Satuan', 'Wajib' => 'Ya', 'Penjelasan' => "Harus sama persis dengan salah satu satuan berikut: \n$units"],
            ['Kolom' => 'Harga Beli', 'Wajib' => 'Ya', 'Penjelasan' => 'Angka (contoh: 45000)'],
            ['Kolom' => 'Harga Jual', 'Wajib' => 'Ya', 'Penjelasan' => 'Angka (contoh: 55000)'],
            ['Kolom' => 'Stok Awal', 'Wajib' => 'Tidak', 'Penjelasan' => 'Angka desimal diperbolehkan. Default 0 jika dikosongkan.'],
            ['Kolom' => 'Batas Min Stok', 'Wajib' => 'Tidak', 'Penjelasan' => 'Angka batas minimum stok untuk notifikasi. Default 0.'],
            ['Kolom' => 'Satuan Grosir', 'Wajib' => 'Tidak', 'Penjelasan' => "Opsional. Satuan untuk grosir/partai besar. Referensi: \n$units"],
            ['Kolom' => 'Konversi', 'Wajib' => 'Tidak', 'Penjelasan' => 'Opsional. Jumlah satuan dasar dalam 1 satuan grosir (misal: 1 Dus = 12 Pcs, maka isi 12)'],
            ['Kolom' => 'Harga Beli Grosir', 'Wajib' => 'Tidak', 'Penjelasan' => 'Opsional. Harga beli untuk satuan grosir'],
            ['Kolom' => 'Harga Jual Grosir', 'Wajib' => 'Tidak', 'Penjelasan' => 'Opsional. Harga jual untuk satuan grosir'],
        ]);
    }

    public function headings(): array
    {
        return [
            'Nama Kolom',
            'Wajib Diisi?',
            'Keterangan & Referensi Valid',
        ];
    }

    public function title(): string
    {
        return 'Petunjuk & Referensi';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('C2:C9')->getAlignment()->setWrapText(true);
        return [
            1 => ['font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']], 'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['argb' => 'FFF59E0B']]],
        ];
    }
}
