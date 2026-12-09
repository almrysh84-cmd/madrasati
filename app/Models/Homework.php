<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Homework extends Model
{
    use \App\Traits\BelongsToTenant;
    use HasFactory;
    use HasTranslations;

    public $translatable = ['title', 'description'];

    /**
     * P0-9 fix: Mass Assignment — explicit $fillable.
     */
    protected $fillable = [
        'title', 'description', 'type', 'due_date', 'score',
        'subject_id', 'grade_id', 'classroom_id', 'section_id',
        'teacher_id', 'file_name',
    ];

    protected $table = 'homeworks';

    // جلب المادة الدراسية
    public function subject()
    {
        return $this->belongsTo('App\Models\Subject', 'subject_id');
    }

    // جلب المرحلة الدراسية
    public function grade()
    {
        return $this->belongsTo('App\Models\Grade', 'grade_id');
    }

    // جلب الصف الدراسي
    public function classroom()
    {
        return $this->belongsTo('App\Models\Classroom', 'classroom_id');
    }

    // جلب القسم
    public function section()
    {
        return $this->belongsTo('App\Models\Section', 'section_id');
    }

    // جلب المعلم
    public function teacher()
    {
        return $this->belongsTo('App\Models\Teacher', 'teacher_id');
    }

    // جلب اسئلة الواجب (للنوع question)
    public function questions()
    {
        return $this->hasMany('App\Models\HomeworkQuestion', 'homework_id');
    }

    // تسليمات الطلاب لهذا الواجب
    public function submissions()
    {
        return $this->hasMany('App\Models\HomeworkSubmission', 'homework_id');
    }

    /** هل الواجب مقيّم بدرجة؟ (score فارغ/صفر = غير مقيّم) */
    public function getIsGradedAttribute(): bool
    {
        return $this->score !== null && (int) $this->score > 0;
    }
}
