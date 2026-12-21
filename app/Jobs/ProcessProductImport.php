<?php

namespace App\Jobs;

use App\Models\ProductImportLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductImport;
use Exception;
use Illuminate\Support\Facades\Log;

class ProcessProductImport implements ShouldQueue
{
    use Queueable;

    public $timeout = 600;

    protected $log;

    public function __construct(ProductImportLog $log)
    {
        $this->log = $log;
    }

    public function handle(): void
    {
        // Pastikan file masih ada
        if (!$this->log->temp_file_path || !Storage::exists($this->log->temp_file_path)) {
            $this->markAsFailed("File temporary tidak ditemukan. Mungkin sudah terhapus.");
            return;
        }

        try {
            DB::transaction(function () {
                $import = new ProductImport($this->log->id, $this->log->store_id);
                
                Excel::import($import, $this->log->temp_file_path);

                $successCount = $import->getSuccessCount();
                $failedCount = $import->getFailedCount();
                $errors = $import->getErrorDetails();

                $status = 'completed';
                if ($failedCount > 0) {
                    $status = $successCount > 0 ? 'completed_with_errors' : 'failed';
                }

                $this->log->update([
                    'status' => $status,
                    'total_rows' => $successCount + $failedCount,
                    'success_count' => $successCount,
                    'failed_count' => $failedCount,
                    'error_details' => count($errors) > 0 ? $errors : null,
                ]);
            });
            
            // Hapus file setelah sukses keseluruhan transaksi
            Storage::delete($this->log->temp_file_path);
            
        } catch (Exception $e) {
            // DB Transaction otomatis me-rollback semua insert Product dan ProductStock di dalam closure
            Log::error('Product Import Failed: ' . $e->getMessage());
            
            $this->markAsFailed('Terjadi kesalahan fatal saat menyimpan ke database: ' . $e->getMessage());
            
            // Walaupun gagal, file yatim bisa dihapus atau dibiarkan untuk di-debug.
            // Sesuai spec, biarkan cron job CleanupOrphanImports yang membersihkannya nanti jika dibiarkan.
            // Tapi lebih aman dihapus saja untuk hemat storage.
            Storage::delete($this->log->temp_file_path);
        }
    }

    protected function markAsFailed($reason)
    {
        $this->log->update([
            'status' => 'failed',
            'error_details' => [
                ['row' => '-', 'sku' => '-', 'message' => $reason]
            ]
        ]);
    }
}
