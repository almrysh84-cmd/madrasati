<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ExportLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'entity', 'filename', 'format', 'rows', 'status', 'expires_at',
    ];

    protected $casts = ['rows' => 'integer', 'expires_at' => 'datetime'];

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
