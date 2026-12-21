<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class BackupController extends Controller
{
    private const ALLOWED_FILENAME_REGEX = '/^backup_[A-Za-z0-9_.-]+\.(sql|sql\.gz|sqlite)$/';

    public function index()
    {
        $backupDir = storage_path('app/backups');
        $backups = collect();

        if (File::isDirectory($backupDir)) {
            $backups = collect(File::files($backupDir))
                ->filter(fn ($file) => preg_match(self::ALLOWED_FILENAME_REGEX, $file->getFilename()))
                ->map(fn ($file) => [
                    'name' => $file->getFilename(),
                    'size_bytes' => $file->getSize(),
                    'size_human' => $this->formatBytes($file->getSize()),
                    'modified_at' => \Carbon\Carbon::createFromTimestamp($file->getMTime()),
                ])
                ->sortByDesc('modified_at')
                ->values();
        }

        return view('settings.backup', compact('backups'));
    }

    public function store(Request $request)
    {
        $exitCode = Artisan::call('db:backup', ['--keep' => 14]);
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            return back()->with('error', $output ?: 'Gagal membuat file backup database.');
        }

        ActivityLogger::log('backup.create', 'Membuat backup database manual via menu Pengaturan');

        return redirect()->route('settings.backup.index')->with('success', $output ?: 'Backup database berhasil dibuat.');
    }

    public function download(string $filename)
    {
        $safePath = $this->resolveSafeBackupPath($filename);
        ActivityLogger::log('backup.download', "Mengunduh file backup {$filename}");

        return response()->download($safePath, $filename);
    }

    public function destroy(string $filename)
    {
        $safePath = $this->resolveSafeBackupPath($filename);
        File::delete($safePath);

        ActivityLogger::log('backup.delete', "Menghapus file backup {$filename}");

        return redirect()->route('settings.backup.index')->with('success', "File backup {$filename} berhasil dihapus.");
    }

    private function resolveSafeBackupPath(string $filename): string
    {
        $baseName = basename($filename);
        if ($baseName !== $filename || !preg_match(self::ALLOWED_FILENAME_REGEX, $baseName)) {
            abort(404, 'File backup tidak valid.');
        }

        $path = storage_path('app/backups' . DIRECTORY_SEPARATOR . $baseName);
        if (!File::isFile($path)) {
            abort(404, 'File backup tidak ditemukan.');
        }

        return $path;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}
