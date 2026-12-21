<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanupOrphanImports extends Command
{
    protected $signature = 'imports:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up orphaned temporary excel files from incomplete mass imports';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $cutoff = now()->subHours(24);
        
        $orphans = \App\Models\ProductImportLog::where('status', 'processing')
            ->where('created_at', '<', $cutoff)
            ->get();

        $count = 0;
        foreach ($orphans as $log) {
            if ($log->temp_file_path && \Illuminate\Support\Facades\Storage::exists($log->temp_file_path)) {
                \Illuminate\Support\Facades\Storage::delete($log->temp_file_path);
            }
            
            $log->update([
                'status' => 'failed',
                'error_details' => [
                    ['row' => '-', 'sku' => '-', 'message' => 'Proses import dibatalkan atau terhenti secara tidak terduga. (Timeout/Orphaned > 24h)']
                ]
            ]);
            $count++;
        }

        $this->info("Successfully cleaned up $count orphaned import files.");
    }
}
