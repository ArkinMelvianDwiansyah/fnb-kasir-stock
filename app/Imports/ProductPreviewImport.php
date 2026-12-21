<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Product;

class ProductPreviewImport implements ToCollection, WithHeadingRow
{
    protected $validRows = [];
    protected $invalidRows = [];
    protected $seenSkus = [];

    // Caches
    protected $categories = [];
    protected $units = [];
    protected $existingSkus = [];

    public function __construct()
    {
        // Load lookups for O(1) case-insensitive matching
        Category::all()->each(function ($cat) {
            $this->categories[strtolower(trim($cat->name))] = $cat->id;
        });

        Unit::all()->each(function ($unit) {
            $this->units[strtolower(trim($unit->name))] = $unit->id;
        });

        // Load existing SKUs
        $this->existingSkus = Product::pluck('sku')->map(fn($sku) => strtolower(trim($sku)))->toArray();
    }

    public function collection(Collection $rows)
    {
        $rowIndex = 1; // Offset for header (usually 1 + 1 for data)
        
        foreach ($rows as $row) {
            $rowIndex++;
            
            // Skip empty rows completely
            if (!isset($row['nama_produk']) && !isset($row['sku'])) {
                continue;
            }

            $errors = [];
            
            // 1. Mandatory Fields
            $namaProduk = trim($row['nama_produk'] ?? '');
            $sku = trim($row['sku'] ?? '');
            $kategori = trim($row['kategori'] ?? '');
            $satuan = trim($row['satuan'] ?? '');
            $hargaBeli = $row['harga_beli'] ?? null;
            $hargaJual = $row['harga_jual'] ?? null;
            
            // Multi-unit fields
            $satuanGrosir = trim($row['satuan_grosir'] ?? '');
            $konversi = $row['konversi'] ?? null;
            $hargaBeliGrosir = $row['harga_beli_grosir'] ?? null;
            $hargaJualGrosir = $row['harga_jual_grosir'] ?? null;
            
            if ($namaProduk === '') $errors[] = "Nama Produk wajib diisi.";
            if ($sku === '') $errors[] = "SKU wajib diisi.";
            
            // 2. SKU Validation
            $skuLower = strtolower($sku);
            if ($sku !== '') {
                if (in_array($skuLower, $this->existingSkus)) {
                    $errors[] = "SKU '$sku' sudah terdaftar di database, gunakan SKU baru.";
                }
                if (in_array($skuLower, $this->seenSkus)) {
                    $errors[] = "SKU '$sku' duplikat di dalam file ini.";
                } else {
                    $this->seenSkus[] = $skuLower;
                }
            }

            // 3. Category & Unit Validation
            $catId = null;
            if ($kategori === '') {
                $errors[] = "Kategori wajib diisi.";
            } else {
                $catLower = strtolower($kategori);
                if (!isset($this->categories[$catLower])) {
                    $errors[] = "Kategori '$kategori' tidak ditemukan di database.";
                } else {
                    $catId = $this->categories[$catLower];
                }
            }

            $unitId = null;
            if ($satuan === '') {
                $errors[] = "Satuan wajib diisi.";
            } else {
                $satLower = strtolower($satuan);
                if (!isset($this->units[$satLower])) {
                    $errors[] = "Satuan '$satuan' tidak ditemukan di database.";
                } else {
                    $unitId = $this->units[$satLower];
                }
            }

            // 4. Numeric Validation
            if (!is_numeric($hargaBeli) || $hargaBeli < 0) {
                $errors[] = "Harga Beli harus berupa angka >= 0.";
            }
            if (!is_numeric($hargaJual) || $hargaJual < 0) {
                $errors[] = "Harga Jual harus berupa angka >= 0.";
            }

            $stokAwal = $row['stok_awal'] ?? 0;
            if ($stokAwal !== '' && (!is_numeric($stokAwal) || $stokAwal < 0)) {
                $errors[] = "Stok Awal harus berupa angka >= 0.";
            }
            $stokAwal = $stokAwal === '' ? 0 : (float)$stokAwal;

            $minStok = $row['batas_min_stok'] ?? 0;
            if ($minStok !== '' && (!is_numeric($minStok) || $minStok < 0)) {
                $errors[] = "Batas Min Stok harus berupa angka >= 0.";
            }
            $minStok = $minStok === '' ? 0 : (float)$minStok;

            // 5. Multi Unit Validation
            $isMultiUnit = false;
            $altUnitId = null;
            if ($satuanGrosir !== '') {
                $isMultiUnit = true;
                $satGrosirLower = strtolower($satuanGrosir);
                if (!isset($this->units[$satGrosirLower])) {
                    $errors[] = "Satuan Grosir '$satuanGrosir' tidak ditemukan di database.";
                } else {
                    $altUnitId = $this->units[$satGrosirLower];
                }
                
                if ($konversi === '' || !is_numeric($konversi) || $konversi < 0.01) {
                    $errors[] = "Konversi wajib diisi angka >= 0.01 jika menggunakan satuan grosir.";
                }
                
                if ($hargaBeliGrosir !== '' && $hargaBeliGrosir !== null && (!is_numeric($hargaBeliGrosir) || $hargaBeliGrosir < 0)) {
                    $errors[] = "Harga Beli Grosir harus berupa angka >= 0.";
                }
                
                if ($hargaJualGrosir === '' || $hargaJualGrosir === null || !is_numeric($hargaJualGrosir) || $hargaJualGrosir < 0) {
                    $errors[] = "Harga Jual Grosir wajib diisi angka >= 0 jika menggunakan satuan grosir.";
                }
            }

            // Decision
            $parsedRow = [
                'row' => $rowIndex,
                'nama_produk' => $namaProduk,
                'sku' => $sku,
                'category_id' => $catId,
                'unit_id' => $unitId,
                'buy_price' => $hargaBeli,
                'sell_price' => $hargaJual,
                'stock' => $stokAwal,
                'min_stock' => $minStok,
                'is_multi_unit' => $isMultiUnit,
                'alt_unit_id' => $altUnitId,
                'conversion_rate' => $isMultiUnit ? $konversi : null,
                'alt_buy_price' => $isMultiUnit ? $hargaBeliGrosir : null,
                'alt_sell_price' => $isMultiUnit ? $hargaJualGrosir : null,
            ];

            if (count($errors) > 0) {
                $parsedRow['errors'] = $errors;
                $this->invalidRows[] = $parsedRow;
            } else {
                $this->validRows[] = $parsedRow;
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
