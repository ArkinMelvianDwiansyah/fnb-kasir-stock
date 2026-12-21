<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductImportLog;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Str;

class ProductImportController extends Controller
{
    public function index()
    {
        $logs = ProductImportLog::with('user')->orderBy('created_at', 'desc')->paginate(10);
        return view('settings.imports.index', compact('logs'));
    }

    public function template()
    {
        return Excel::download(new \App\Exports\ProductTemplateExport, 'Template_Import_Produk.xlsx');
    }

    public function export()
    {
        return Excel::download(new \App\Exports\ProductsExport, 'Backup_Data_Produk_' . date('Ymd_His') . '.xlsx');
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ]);

        $file = $request->file('file');
        $filename = 'import_' . date('YmdHis') . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('temp-imports', $filename);

        $log = ProductImportLog::create([
            'user_id' => auth()->id(),
            'store_id' => auth()->user()->store_id ?? (\App\Models\Store::first()->id ?? 1),
            'original_filename' => $file->getClientOriginalName(),
            'temp_file_path' => $path,
            'status' => 'processing',
        ]);

        $import = new \App\Imports\ProductPreviewImport();
        Excel::import($import, $path);

        $validRows = $import->getValidRows();
        $invalidRows = $import->getInvalidRows();

        return view('settings.imports.preview', compact('log', 'validRows', 'invalidRows'));
    }

    public function process(Request $request)
    {
        $request->validate([
            'log_id' => 'required|exists:product_import_logs,id',
        ]);

        $log = ProductImportLog::findOrFail($request->log_id);

        if ($log->status !== 'processing' || !$log->temp_file_path) {
            return redirect()->route('settings.imports.index')->with('error', 'Sesi import tidak valid atau sudah kadaluarsa.');
        }

        // Dispatch Job
        \App\Jobs\ProcessProductImport::dispatch($log);

        return redirect()->route('settings.imports.index')->with('success', 'Proses import sedang berjalan di latar belakang. Silakan cek tabel histori untuk memantau status.');
    }

    public function cancel(Request $request)
    {
        $request->validate([
            'log_id' => 'required|exists:product_import_logs,id',
        ]);

        $log = ProductImportLog::findOrFail($request->log_id);

        if ($log->status === 'processing') {
            if ($log->temp_file_path && Storage::exists($log->temp_file_path)) {
                Storage::delete($log->temp_file_path);
            }
            $log->delete();
        }

        return redirect()->route('settings.imports.index')->with('info', 'Preview import berhasil dibatalkan.');
    }
}
