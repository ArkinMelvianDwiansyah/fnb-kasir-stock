<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ActivityLogger
{
    /**
     * Record a sensitive staff action without interrupting the primary workflow on telemetry failure.
     */
    public static function log(
        string $action,
        string $description,
        ?Model $model = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): void {
        try {
            $req = request();
            ActivityLog::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => substr($action, 0, 100),
                'description' => $description,
                'model_type' => $model ? get_class($model) : null,
                'model_id' => $model?->getKey(),
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $req?->ip(),
                'user_agent' => $req?->userAgent() ? substr((string) $req->userAgent(), 0, 500) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ActivityLogger failed: ' . $e->getMessage());
        }
    }
}
