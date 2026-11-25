<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Feature 1 — نوع رسوم قابل للتخصيص من الواجهة (شهري/سنوي/مرة واحدة/فصلي).
 */
class FeeType extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'name_ar', 'name_en', 'code', 'frequency', 'amount',
        'Grade_id', 'Classroom_id', 'is_active', 'auto_generate',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'is_active'    => 'boolean',
        'auto_generate'=> 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name_ar', 'code', 'frequency', 'amount', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('fee_type')
            ->setDescriptionForEvent(fn(string $e) => "تم {$e} نوع رسوم");
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'Grade_id');
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class, 'Classroom_id');
    }

    public function assignments()
    {
        return $this->hasMany(FeeAssignment::class, 'fee_type_id');
    }

    /** اسم موحَّد عربي/إنجليزي حسب اللغة الحالية */
    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : ($this->name_en ?: $this->name_ar);
    }
}
