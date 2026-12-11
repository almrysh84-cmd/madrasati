<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Attendance extends Model
{
    use \App\Traits\BelongsToTenant;
    use LogsActivity;

    /**
     * إعدادات تسجيل النشاطات
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['student_id', 'attendence_date', 'attendence_status'])
            ->logOnlyDirty()
            ->useLogName('attendance')
            ->setDescriptionForEvent(fn(string $eventName) => "تم {$eventName} سجل حضور");
    }

    protected $fillable = [
        'student_id',
        'grade_id',
        'classroom_id',
        'section_id',
        'subject_id',
        'teacher_id',
        'attendence_date',
        'attendence_status',
        'is_late',
        'excuse_reason',
        'excuse_status',
        'excused_by',
        'excused_at',
    ];

    /** الحالات التي تُحتسب غياباً (للإحصاءات والتقارير) */
    public const ABSENT_STATUSES = ['absent']; // attendence_status=false → غياب

    public function excuser()
    {
        return $this->belongsTo(\App\Models\User::class, 'excused_by');
    }


    public function students()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }


    public function gender()
    {
        return $this->belongsTo(Gender::class, 'gender_id');
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    // علاقة بين الحضور والمواد الدراسية
    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
