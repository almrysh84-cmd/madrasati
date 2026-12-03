<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Feature 2 — نوع مخالفة قابل للتعريف من الواجهة (low/medium/high + إجراء افتراضي).
 */
class ViolationType extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'name_ar', 'name_en', 'severity', 'default_points', 'default_action_ar', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'default_points' => 'integer'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name_ar', 'severity', 'default_points', 'is_active'])
            ->logOnlyDirty()->useLogName('violation_type')
            ->setDescriptionForEvent(fn(string $e) => "تم {$e} نوع مخالفة");
    }

    public function violations()
    {
        return $this->hasMany(Violation::class, 'violation_type_id');
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : ($this->name_en ?: $this->name_ar);
    }
}
