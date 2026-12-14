<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Subject extends Model
{
    use \App\Traits\BelongsToTenant;
    use HasFactory;
    use HasTranslations;

    public $translatable = ['name'];

    protected $fillable = [
        'name', 'grade_id', 'classroom_id', 'section_id', 'term', 'is_active', 'teacher_id'];

    protected $casts = [
        'is_active' => 'boolean',
        'term'      => 'integer',
    ];


    // جلب اسم المراحل الدراسية

    public function grade()
    {
        return $this->belongsTo('App\Models\Grade', 'grade_id');
    }

    // جلب اسم الصفوف الدراسية
    public function classroom()
    {
        return $this->belongsTo('App\Models\Classroom', 'classroom_id');
    }

    // جلب القسم (علمي/أدبي) للمواد المرتبطة بقسم في الثانوية
    public function section()
    {
        return $this->belongsTo('App\Models\Section', 'section_id');
    }

    // جلب اسم المعلم
    public function teacher()
    {
        return $this->belongsTo('App\Models\Teacher', 'teacher_id');
    }

    // المواد المفعّلة فقط (للإسناد والرصد)
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * تسمية كاملة تميّز المواد المتشابهة في القوائم: الاسم + المرحلة/الصف/القسم + الترم.
     * عندما يدرّس المعلم مادة واحدة في أكثر من صف تظهر الأسماء متطابقة،
     * فنُلحق بكل اسم صفّه وفصله وترمه كي يستطيع الاختيار.
     */
    public function getFullLabelAttribute(): string
    {
        $locale = app()->getLocale() ?: 'ar';
        $label = $this->getTranslation('name', $locale);
        $parts = [];
        if ($this->grade) {
            $parts[] = $this->grade->getTranslation('Name', $locale);
        }
        if ($this->classroom) {
            $parts[] = $this->classroom->getTranslation('Name_Class', $locale);
        }
        if ($this->section) {
            $parts[] = $this->section->getTranslation('Name_Section', $locale);
        }
        if (!empty($parts)) {
            $label .= ' — ' . implode(' / ', $parts);
        }
        if ($this->term) {
            $label .= ' (ترم ' . $this->term . ')';
        }
        return $label;
    }

    // جلب الواجبات المرتبطة بالمادة
    public function homeworks()
    {
        return $this->hasMany('App\Models\Homework', 'subject_id');
    }

    // جلب تقديرات الطلاب المرتبطة بالمادة
    public function studentGrades()
    {
        return $this->hasMany('App\Models\StudentGrade', 'subject_id');
    }
}
