<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Store;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiningTableController extends Controller
{
    public function index(Request $request)
    {
        $storeId = $this->resolveStoreId($request);
        $zoneFilter = trim((string) $request->query('zone', ''));

        $allTables = DiningTable::where('store_id', $storeId)
            ->with(['activeOpenBill.items', 'activeOpenBill.user'])
            ->orderBy('zone')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        $zones = $allTables->pluck('zone')->filter()->unique()->values();

        $filteredTables = $zoneFilter !== ''
            ? $allTables->where('zone', $zoneFilter)->values()
            : $allTables;

        $activeTables = $allTables->where('is_active', true);
        $stats = [
            'total' => $activeTables->count(),
            'available' => $activeTables->filter(fn (DiningTable $t) => $t->effective_status === 'available')->count(),
            'occupied' => $activeTables->filter(fn (DiningTable $t) => $t->effective_status === 'occupied')->count(),
            'reserved' => $activeTables->filter(fn (DiningTable $t) => $t->effective_status === 'reserved')->count(),
            'active_revenue' => (float) $activeTables->sum(fn (DiningTable $t) => (float) ($t->activeOpenBill?->grand_total ?? 0)),
        ];

        $canManageTables = (bool) $request->user()?->hasAnyRole(['Owner', 'Admin Toko']);

        return view('tables.index', [
            'tables' => $filteredTables,
            'zones' => $zones,
            'zoneFilter' => $zoneFilter,
            'stats' => $stats,
            'canManageTables' => $canManageTables,
        ]);
    }

    public function apiIndex(Request $request)
    {
        $storeId = $this->resolveStoreId($request);

        $tables = DiningTable::where('store_id', $storeId)
            ->where('is_active', true)
            ->with(['activeOpenBill.items'])
            ->orderBy('zone')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->map(fn (DiningTable $table) => $this->formatTable($table))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $tables,
        ]);
    }

    public function store(Request $request)
    {
        $storeId = $this->resolveStoreId($request);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dining_tables', 'code')->where('store_id', $storeId),
            ],
            'name' => 'required|string|max:60',
            'zone' => 'required|string|max:40',
            'capacity' => 'required|integer|min:1|max:50',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $table = DiningTable::create([
            'store_id' => $storeId,
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'zone' => trim($validated['zone']),
            'capacity' => (int) $validated['capacity'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'status' => 'available',
            'is_active' => true,
        ]);

        ActivityLogger::log('table.create', "Menambahkan meja {$table->code} ({$table->name} - {$table->zone})", $table);

        return redirect()->route('tables.index')->with('success', "Meja {$table->code} berhasil ditambahkan.");
    }

    public function update(Request $request, DiningTable $diningTable)
    {
        $this->authorizeStore($request, $diningTable);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dining_tables', 'code')
                    ->where('store_id', $diningTable->store_id)
                    ->ignore($diningTable->id),
            ],
            'name' => 'required|string|max:60',
            'zone' => 'required|string|max:40',
            'capacity' => 'required|integer|min:1|max:50',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        if (array_key_exists('is_active', $validated) && ! $validated['is_active'] && $diningTable->openBills()->where('status', 'open')->exists()) {
            return back()->with('error', "Meja {$diningTable->code} sedang memiliki Open Bill aktif sehingga tidak dapat dinonaktifkan.");
        }

        $diningTable->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'zone' => trim($validated['zone']),
            'capacity' => (int) $validated['capacity'],
            'sort_order' => (int) ($validated['sort_order'] ?? $diningTable->sort_order),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $diningTable->is_active,
        ]);

        ActivityLogger::log('table.update', "Memperbarui meja {$diningTable->code}", $diningTable);

        return redirect()->route('tables.index')->with('success', "Meja {$diningTable->code} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, DiningTable $diningTable)
    {
        $this->authorizeStore($request, $diningTable);

        $validated = $request->validate([
            'status' => 'required|string|in:available,reserved',
        ]);

        if ($diningTable->openBills()->where('status', 'open')->exists()) {
            $message = "Meja {$diningTable->code} sedang terisi Open Bill aktif. Selesaikan atau batalkan bill terlebih dahulu.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $diningTable->update(['status' => $validated['status']]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status meja diperbarui.',
                'data' => $this->formatTable($diningTable->fresh(['activeOpenBill.items'])),
            ]);
        }

        return redirect()->route('tables.index')->with('success', "Status meja {$diningTable->code} berhasil diperbarui.");
    }

    public function destroy(Request $request, DiningTable $diningTable)
    {
        $this->authorizeStore($request, $diningTable);

        if ($diningTable->openBills()->where('status', 'open')->exists()) {
            return back()->with('error', "Meja {$diningTable->code} tidak bisa dihapus karena masih memiliki Open Bill aktif.");
        }

        $code = $diningTable->code;
        $diningTable->delete();

        ActivityLogger::log('table.delete', "Menghapus meja {$code}", $diningTable);

        return redirect()->route('tables.index')->with('success', "Meja {$code} berhasil dihapus.");
    }

    public function formatTable(DiningTable $table): array
    {
        $bill = $table->activeOpenBill;
        $effectiveStatus = $bill ? 'occupied' : ($table->status === 'reserved' ? 'reserved' : 'available');

        return [
            'id' => $table->id,
            'code' => $table->code,
            'name' => $table->name,
            'zone' => $table->zone,
            'capacity' => $table->capacity,
            'status' => $effectiveStatus,
            'active_open_bill' => $bill ? [
                'id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'guest_name' => $bill->guest_name ?: 'Tamu Umum',
                'grand_total' => (float) $bill->grand_total,
                'items_count' => round((float) $bill->items->sum('qty'), 3),
                'unprinted_items_count' => round((float) $bill->unprinted_items_count, 3),
                'elapsed_minutes' => $bill->created_at ? max(0, (int) $bill->created_at->diffInMinutes(now())) : 0,
            ] : null,
        ];
    }

    private function resolveStoreId(Request $request): int
    {
        return (int) ($request->user()->store_id ?? (Store::first()->id ?? 1));
    }

    private function authorizeStore(Request $request, DiningTable $diningTable): void
    {
        $userStoreId = $this->resolveStoreId($request);
        if ($diningTable->store_id != $userStoreId && ! $request->user()->hasRole('Owner')) {
            abort(403, 'Unauthorized access to dining table.');
        }
    }
}
