<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $customers = $query->orderBy('name', 'asc')->paginate(15)->withQueryString();
        return view('customers.index', compact('customers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => 'nullable|digits:16|unique:customers,nik',
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|max:100|unique:customers',
            'phone' => 'nullable|string|max:20|unique:customers',
            'address' => 'nullable|string',
            'notes' => 'nullable|string'
        ]);

        $validated['is_active'] = $request->has('is_active');

        Customer::create($validated);
        return back()->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'nik' => 'nullable|digits:16|unique:customers,nik,' . $customer->id,
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|max:100|unique:customers,email,' . $customer->id,
            'phone' => 'nullable|string|max:20|unique:customers,phone,' . $customer->id,
            'address' => 'nullable|string',
            'notes' => 'nullable|string'
        ]);

        $validated['is_active'] = $request->has('is_active');

        $customer->update($validated);
        return back()->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        if (\App\Models\Transaction::where('customer_id', $customer->id)->exists()) {
            return back()->with('error', 'Pelanggan tidak bisa dihapus karena memiliki riwayat transaksi.');
        }

        $customer->delete();
        return back()->with('success', 'Data pelanggan berhasil dihapus.');
    }

    public function show(Customer $customer)
    {
        $transactions = \App\Models\Transaction::where('customer_id', $customer->id)
            ->latest()
            ->paginate(15);
            
        $totalBelanja = \App\Models\Transaction::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->sum('grand_total');
            
        $frekuensiBelanja = \App\Models\Transaction::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->count();
            
        $rataRataBelanja = $frekuensiBelanja > 0 ? $totalBelanja / $frekuensiBelanja : 0;
        
        $transaksiTerakhir = \App\Models\Transaction::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->latest()
            ->first();

        return view('customers.show', compact(
            'customer', 
            'transactions', 
            'totalBelanja', 
            'frekuensiBelanja', 
            'rataRataBelanja', 
            'transaksiTerakhir'
        ));
    }
}
