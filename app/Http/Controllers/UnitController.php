<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $units = Unit::withCount('products')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('abbreviation', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('units.index', compact('units'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:units',
            'abbreviation' => 'required|string|max:10'
        ]);

        $validated['is_active'] = true;

        $unit = Unit::create($validated);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'unit' => $unit,
                'message' => 'Satuan berhasil ditambahkan.'
            ]);
        }

        return back()->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function update(Request $request, Unit $unit)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:units,name,' . $unit->id,
            'abbreviation' => 'required|string|max:10'
        ]);

        $unit->update($validated);
        return back()->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit)
    {
        if ($unit->products()->count() > 0) {
            return back()->with('error', 'Satuan tidak bisa dihapus karena sedang digunakan oleh ' . $unit->products()->count() . ' produk.');
        }

        $unit->delete();
        return back()->with('success', 'Satuan berhasil dihapus.');
    }
}
