<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerImportLog extends Model
{
    protected $fillable = [
        'user_id',
        'store_id',
        'original_filename',
        'temp_file_path',
        'status',
        'total_rows',
        'success_count',
        'failed_count',
        'error_details',
    ];

    protected $casts = [
        'error_details' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
