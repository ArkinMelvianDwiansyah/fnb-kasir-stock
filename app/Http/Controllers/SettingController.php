<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\AppSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingController extends Controller
{
    public function index()
    {
        $store = Store::first() ?? new Store();

        return view('settings.index', compact('store'));
    }

    public function updateStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'email' => 'nullable|email|max:255',
            'tax_number' => 'nullable|string|max:100',
            'receipt_footer' => 'nullable|string|max:1000',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'login_banner' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $store = Store::first();
        if (!$store) {
            $store = new Store();
        }

        if ($request->hasFile('logo')) {
            if ($store->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($store->logo_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($store->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        if ($request->hasFile('login_banner')) {
            if ($store->login_banner && \Illuminate\Support\Facades\Storage::disk('public')->exists($store->login_banner)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($store->login_banner);
            }
            $validated['login_banner'] = $request->file('login_banner')->store('banners', 'public');
        }

        $store->fill($validated);
        $store->is_active = true;
        $store->save();

        return redirect()->route('settings.index')->with('success', 'Profil toko berhasil diperbarui.');
    }

    public function receipt()
    {
        $store = Store::first() ?? new Store();
        return view('settings.receipt', compact('store'));
    }

    public function updateReceipt(Request $request)
    {
        $validated = $request->validate([
            'receipt_printer_width' => 'required|in:58,80,100,halfpage',
            'receipt_auto_print' => 'boolean',
            'receipt_print_method' => 'nullable|in:browser,qz,rawbt',
            'receipt_qz_printer_name' => 'nullable|string|max:100',
        ]);

        $store = Store::first();
        if (!$store) {
            $store = new Store();
        }

        $store->receipt_printer_width = $validated['receipt_printer_width'];
        $store->receipt_auto_print = $request->has('receipt_auto_print');
        $store->receipt_print_method = $validated['receipt_print_method'] ?? 'browser';
        $store->receipt_qz_printer_name = $validated['receipt_qz_printer_name'] ?? null;
        $store->save();

        return redirect()->route('settings.receipt')->with('success', 'Pengaturan struk dan printer berhasil diperbarui.');
    }

    public function payment()
    {
        $store = Store::with('bankAccounts')->first() ?? new Store();
        return view('settings.payment', compact('store'));
    }

    public function updateQris(Request $request)
    {
        $validated = $request->validate([
            'qris_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $store = Store::first();
        if (!$store) {
            $store = new Store();
        }

        if ($request->hasFile('qris_image')) {
            if ($store->qris_image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($store->qris_image_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($store->qris_image_path);
            }
            $store->qris_image_path = $request->file('qris_image')->store('qris', 'public');
            $store->is_active = true;
            $store->save();
        }

        return redirect()->route('settings.payment')->with('success', 'Gambar QRIS berhasil diperbarui.');
    }

    public function storeBankAccount(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'account_name' => 'required|string|max:255',
        ]);

        $store = Store::first();
        if (!$store) {
            return redirect()->back()->with('error', 'Silakan isi Profil Toko terlebih dahulu.');
        }

        $store->bankAccounts()->create([
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_name' => $validated['account_name'],
            'is_primary' => $store->bankAccounts()->count() === 0,
        ]);

        return redirect()->route('settings.payment')->with('success', 'Rekening bank berhasil ditambahkan.');
    }

    public function destroyBankAccount(\App\Models\StoreBankAccount $bankAccount)
    {
        $bankAccount->delete();

        // If we deleted the primary account, set another one as primary if exists
        if ($bankAccount->is_primary) {
            $nextAccount = \App\Models\StoreBankAccount::where('store_id', $bankAccount->store_id)->first();
            if ($nextAccount) {
                $nextAccount->update(['is_primary' => true]);
            }
        }

        return redirect()->route('settings.payment')->with('success', 'Rekening bank berhasil dihapus.');
    }

    public function taxDiscount()
    {
        $config = \App\Services\AppSettingService::getTaxDiscountConfig();

        return view('settings.tax_discount', compact('config'));
    }

    public function updateTaxDiscount(Request $request)
    {
        $validated = $request->validate([
            'tax_name' => 'required|string|max:30',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'max_discount_percent' => 'required|numeric|min:0|max:100',
        ]);

        $old = \App\Services\AppSettingService::getTaxDiscountConfig();
        $new = \App\Services\AppSettingService::updateTaxDiscountConfig([
            'tax_enabled' => $request->boolean('tax_enabled'),
            'tax_name' => $validated['tax_name'],
            'tax_rate' => $validated['tax_rate'],
            'max_discount_percent' => $validated['max_discount_percent'],
        ]);

        \App\Services\ActivityLogger::log(
            'settings.tax_discount.update',
            "Memperbarui pengaturan Pajak ({$new['tax_name']} {$new['tax_rate']}%, aktif=" . ($new['tax_enabled'] ? 'ya' : 'tidak') . ") & Maks Diskon Kasir ({$new['max_discount_percent']}%)",
            null,
            $old,
            $new
        );

        return redirect()->route('settings.tax-discount')->with('success', 'Pengaturan Pajak & Diskon berhasil disimpan.');
    }

    public function setPrimaryBankAccount(\App\Models\StoreBankAccount $bankAccount)
    {
        // Set all other accounts to not primary
        \App\Models\StoreBankAccount::where('store_id', $bankAccount->store_id)
            ->where('id', '!=', $bankAccount->id)
            ->update(['is_primary' => false]);
            
        $bankAccount->update(['is_primary' => true]);

        return redirect()->route('settings.payment')->with('success', 'Rekening bank utama berhasil diubah.');
    }
}
