<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ImportLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'entity', 'original_filename', 'stored_filename', 'mode',
        'total_rows', 'imported_rows', 'skipped_rows', 'error_rows', 'errors_file',
        'status', 'column_map', 'rolled_back_at', 'rollback_snapshot',
    ];

    protected $casts = [
        'total_rows' => 'integer', 'imported_rows' => 'integer',
        'skipped_rows' => 'integer', 'error_rows' => 'integer',
        'column_map' => 'array', 'rollback_snapshot' => 'array',
        'rolled_back_at' => 'datetime',
    ];

    public function isRollbackable(): bool
    {
        return $this->rolled_back_at === null
            && $this->created_at->gt(now()->subDay()); // خلال 24 ساعة
    }
}
