<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\CustomerImportLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\CustomerPreviewImport;
use Exception;
use Illuminate\Support\Facades\Log;

class ProcessCustomerImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutes max execution time
    protected $log;

    public function __construct(CustomerImportLog $log)
    {
        $this->log = $log;
    }

    public function handle()
    {
        try {
            if (!$this->log->temp_file_path || !Storage::exists($this->log->temp_file_path)) {
                throw new Exception("File Excel tidak ditemukan di storage.");
            }

            $path = Storage::path($this->log->temp_file_path);
            
            // Get valid rows from Preview Import logic
            $import = new CustomerPreviewImport();
            Excel::import($import, $path);
            
            $validRows = $import->getValidRows();
            $invalidRows = $import->getInvalidRows();
            
            $successCount = 0;
            $failedCount = count($invalidRows);
            $totalRows = count($validRows) + $failedCount;

            $errorDetails = [];
            foreach ($invalidRows as $invalid) {
                $errorDetails[] = [
                    'row' => $invalid['row_number'],
                    'name' => $invalid['name'],
                    'errors' => $invalid['errors']
                ];
            }

            foreach ($validRows as $row) {
                try {
                    Customer::create([
                        'nik' => $row['nik'] ?: null,
                        'name' => $row['name'],
                        'phone' => $row['phone'] ?: null,
                        'email' => $row['email'] ?: null,
                        'address' => $row['address'] ?: null,
                        'notes' => $row['notes'] ?: null,
                        'is_active' => true,
                    ]);
                    $successCount++;
                } catch (Exception $e) {
                    $failedCount++;
                    $errorDetails[] = [
                        'row' => $row['row_number'],
                        'name' => $row['name'],
                        'errors' => ['Database Error: ' . $e->getMessage()]
                    ];
                }
            }

            // Cleanup temp file
            Storage::delete($this->log->temp_file_path);

            $this->log->update([
                'status' => $failedCount > 0 ? 'completed_with_errors' : 'completed',
                'temp_file_path' => null,
                'total_rows' => $totalRows,
                'success_count' => $successCount,
                'failed_count' => $failedCount,
                'error_details' => count($errorDetails) > 0 ? $errorDetails : null,
            ]);

        } catch (Exception $e) {
            Log::error('Customer Import Failed: ' . $e->getMessage());
            
            $this->log->update([
                'status' => 'failed',
                'error_details' => [
                    ['row' => '-', 'name' => '-', 'errors' => ['Fatal Error: ' . $e->getMessage()]]
                ]
            ]);
        }
    }
}
