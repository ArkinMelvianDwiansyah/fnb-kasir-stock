<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use App\Models\Customer;

class CustomerPreviewImport implements ToCollection, WithHeadingRow
{
    private $validRows = [];
    private $invalidRows = [];
    private $existingEmails = [];
    private $existingPhones = [];

    public function __construct()
    {
        $this->existingEmails = Customer::whereNotNull('email')->pluck('email')->toArray();
        $this->existingPhones = Customer::whereNotNull('phone')->pluck('phone')->toArray();
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +1 for 0-index, +1 for heading row
            
            // Skip empty rows
            if (!isset($row['nama_pelanggan_wajib']) && !isset($row['no_hp'])) {
                continue;
            }

            $errors = [];

            // Validation
            if (empty($row['nama_pelanggan_wajib'])) {
                $errors[] = 'Nama Pelanggan wajib diisi.';
            }

            if (!empty($row['email'])) {
                if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Format Email tidak valid.';
                } elseif (in_array($row['email'], $this->existingEmails)) {
                    $errors[] = 'Email sudah terdaftar (Akan di-skip).';
                }
            }

            if (!empty($row['no_hp'])) {
                if (in_array($row['no_hp'], $this->existingPhones)) {
                    $errors[] = 'No HP sudah terdaftar (Akan di-skip).';
                }
            }

            $rowData = [
                'row_number' => $rowNumber,
                'nik' => $row['nik'] ?? null,
                'name' => $row['nama_pelanggan_wajib'] ?? '-',
                'phone' => $row['no_hp'] ?? null,
                'email' => $row['email'] ?? null,
                'address' => $row['alamat'] ?? null,
                'notes' => $row['catatan'] ?? null,
                'errors' => $errors
            ];

            if (count($errors) > 0) {
                $this->invalidRows[] = $rowData;
            } else {
                $this->validRows[] = $rowData;
            }
        }
    }

    public function getValidRows()
    {
        return $this->validRows;
    }

    public function getInvalidRows()
    {
        return $this->invalidRows;
    }
}
