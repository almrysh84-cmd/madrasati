<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Feature 2 — سجل مخالفة طالب.
 */
class Violation extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'violation_type_id', 'student_id', 'Grade_id', 'Classroom_id', 'section_id',
        'severity', 'points', 'action_taken_ar', 'note', 'occurred_on',
        'reported_by', 'reported_by_type', 'parent_notified',
    ];

    protected $casts = [
        'points' => 'integer', 'occurred_on' => 'date', 'parent_notified' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['violation_type_id', 'student_id', 'severity', 'points'])
            ->logOnlyDirty()->useLogName('violation')
            ->setDescriptionForEvent(fn(string $e) => "تم {$e} مخالفة سلوكية");
    }

    public function type()
    {
        return $this->belongsTo(ViolationType::class, 'violation_type_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function scopeHigh(Builder $q): Builder
    {
        return $q->where('severity', 'high');
    }

    /** نطاق خلال شهر */
    public function scopeInMonth(Builder $q, string $month): Builder
    {
        return $q->whereYear('occurred_on', substr($month, 0, 4))
                 ->whereMonth('occurred_on', substr($month, 5, 2));
    }
}
