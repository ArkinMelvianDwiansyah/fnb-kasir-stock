<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $storeId = (int) ($request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1));
        $query = Product::with(['category', 'unit', 'altUnit', 'productStocks', 'modifierGroups']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('sku', $search)
                  ->orWhere('barcode', $search);
            });
        }

        if ($request->filled('status')) {
            $query->where('category_id', $request->status);
        }

        $pagination = $this->resolvePerPageLimit($request, fn () => (clone $query)->count());

        $products = $query->paginate($pagination['limit'])->withQueryString();
        $isPerPageCapped = $pagination['isCapped'];
        
        // Ambil kategori, satuan, dan grup varian/topping untuk form tambah/edit menu
        $categories = \App\Models\Category::all();
        $units = \App\Models\Unit::all();
        $modifierGroups = \App\Models\ModifierGroup::where('store_id', $storeId)
            ->with('options')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        
        return view('products.index', compact('products', 'categories', 'units', 'modifierGroups', 'isPerPageCapped'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);
        $modifierGroupIds = $validated['modifier_group_ids'] ?? [];
        unset($validated['modifier_group_ids']);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('products', 'public');
        }

        $product = Product::create($validated);
        $product->modifierGroups()->sync($modifierGroupIds);

        // Buat data stok awal (0) di gudang default
        $storeId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        \App\Models\ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $storeId,
            'qty' => 0
        ]);

        \App\Services\ActivityLogger::log(
            'product.create',
            "Menambahkan produk baru {$product->name} (SKU: {$product->sku})",
            $product,
            null,
            ['sku' => $product->sku, 'sell_price' => $product->sell_price, 'buy_price' => $product->buy_price]
        );

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validateProduct($request, $product);
        $modifierGroupIds = $validated['modifier_group_ids'] ?? [];
        unset($validated['modifier_group_ids']);

        if ($request->hasFile('photo')) {
            $this->deletePhotoFile($product->photo);
            $validated['photo'] = $request->file('photo')->store('products', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhotoFile($product->photo);
            $validated['photo'] = null;
        } else {
            unset($validated['photo']);
        }

        $oldSnapshot = $product->only(['name', 'sku', 'buy_price', 'sell_price', 'min_stock', 'photo']);
        $product->update($validated);
        if ($request->has('sync_modifiers')) {
            $product->modifierGroups()->sync($modifierGroupIds);
        }
        $newSnapshot = $product->only(['name', 'sku', 'buy_price', 'sell_price', 'min_stock', 'photo']);

        \App\Services\ActivityLogger::log(
            'product.update',
            "Mengubah data produk {$product->name} (SKU: {$product->sku})",
            $product,
            $oldSnapshot,
            $newSnapshot
        );

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->productStocks()->sum('qty') > 0) {
            return back()->with('error', 'Produk tidak bisa dihapus karena masih memiliki sisa stok. Silakan kosongkan stok terlebih dahulu.');
        }

        if (\App\Models\TransactionItem::where('product_id', $product->id)->exists()) {
            return back()->with('error', 'Produk tidak bisa dihapus karena terdapat di dalam riwayat transaksi.');
        }

        $snapshot = $product->only(['name', 'sku', 'sell_price']);
        $this->deletePhotoFile($product->photo);
        if ($product->photo !== null) {
            $product->photo = null;
            $product->saveQuietly();
        }
        $product->delete();
        \App\Services\ActivityLogger::log('product.delete', "Menghapus produk {$snapshot['name']} (SKU: {$snapshot['sku']})", $product, $snapshot, null);
        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Validate product form payload consistently for store and update.
     */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $skuRule = 'required|string|max:50|unique:products,sku' . ($product ? ',' . $product->id : '');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => $skuRule,
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'remove_photo' => 'nullable|boolean',
            'buy_price' => 'nullable|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'category_id' => 'required|exists:categories,id',
            'unit_id' => 'required|exists:units,id',
            'modifier_group_ids' => 'nullable|array',
            'modifier_group_ids.*' => 'integer|exists:modifier_groups,id',
        ]);

        unset($validated['remove_photo']);
        $validated['is_multi_unit'] = false;
        $validated['alt_unit_id'] = null;
        $validated['conversion_rate'] = null;
        $validated['alt_buy_price'] = null;
        $validated['alt_sell_price'] = null;
        $validated['buy_price'] = $validated['buy_price'] ?? 0;
        $validated['min_stock'] = $validated['min_stock'] ?? 0;

        return $validated;
    }

    /**
     * Delete a stored product photo from the public disk when present.
     */
    private function deletePhotoFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
