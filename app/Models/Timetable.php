<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Feature 3 — حصة مُسندة في جدول الحصص.
 */
class Timetable extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'Grade_id', 'Classroom_id', 'section_id', 'period_id', 'subject_id',
        'teacher_id', 'day', 'room', 'double_length', 'academic_year',
    ];

    protected $casts = ['double_length' => 'integer'];

    public function grade()      { return $this->belongsTo(Grade::class, 'Grade_id'); }
    public function classroom()  { return $this->belongsTo(Classroom::class, 'Classroom_id'); }
    public function section()    { return $this->belongsTo(Section::class, 'section_id'); }
    public function period()     { return $this->belongsTo(Period::class, 'period_id'); }
    public function subject()    { return $this->belongsTo(Subject::class, 'subject_id'); }
    public function teacher()    { return $this->belongsTo(Teacher::class, 'teacher_id'); }
}
