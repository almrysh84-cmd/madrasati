<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Student extends Authenticatable
{
    use \App\Traits\BelongsToTenant;
    use HasTranslations, SoftDeletes, Notifiable, LogsActivity;

    // تطبيع البريد لحالة صغيرة عند الحفظ (Postgres حسّاس لحالة الأحرف في '=').
    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = $value !== null ? mb_strtolower(trim($value), 'UTF-8') : $value;
    }
    public $translatable = ['name'];

    /**
     * P0-9 fix: Mass Assignment — replace $guarded = [] with explicit $fillable.
     * password is intentionally NOT fillable here; it is set explicitly via Hash::make().
     */
    protected $fillable = [
        'name', 'email', 'password',
        'username', 'must_change_password',
        'gender_id', 'nationalitie_id', 'blood_id',
        'Date_Birth', 'Grade_id', 'Classroom_id', 'section_id',
        'parent_id', 'academic_year',
    ];

    /**
     * إعدادات تسجيل النشاطات
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'Grade_id', 'Classroom_id', 'section_id'])
            ->logOnlyDirty()
            ->useLogName('student')
            ->setDescriptionForEvent(fn(string $eventName) => "تم {$eventName} طالب");
    }

    // علاقة بين الطلاب والانواع لجلب اسم النوع في جدول الطلاب

    public function gender()
    {
        return $this->belongsTo('App\Models\Gender', 'gender_id');
    }

    // علاقة بين الطلاب والمراحل الدراسية لجلب اسم المرحلة في جدول الطلاب

    public function grade()
    {
        return $this->belongsTo('App\Models\Grade', 'Grade_id');
    }


    // علاقة بين الطلاب الصفوف الدراسية لجلب اسم الصف في جدول الطلاب

    public function classroom()
    {
        return $this->belongsTo('App\Models\Classroom', 'Classroom_id');
    }

    // علاقة بين الطلاب الاقسام الدراسية لجلب اسم القسم  في جدول الطلاب

    public function section()
    {
        return $this->belongsTo('App\Models\Section', 'section_id');
    }

    // علاقة بين الطلاب والجنسيات  لجلب اسم الجنسية  في جدول الجنسيات

    public function Nationality()
    {
        return $this->belongsTo('App\Models\Nationalitie', 'nationalitie_id');
    }

    // علاقة بين الطلاب والاباء لجلب اسم الاب في جدول الاباء

    public function myparent()
    {
        return $this->belongsTo('App\Models\My_Parent', 'parent_id');
    }

    // علاقة بين الطلاب والصور لجلب اسم الصور  في جدول الطلاب
    public function images()
    {
        return $this->morphMany('App\Models\Image', 'imageable');
    }

    // علاقة بين جدول سدادت الطلاب وجدول الطلاب لجلب اجمالي المدفوعات والمتبقي
    public function student_account()
    {
        return $this->hasMany('App\Models\StudentAccount', 'student_id');
    }

    // علاقة بين جدول الطلاب وجدول الحضور والغياب
    public function attendance()
    {
        return $this->hasMany('App\Models\Attendance', 'student_id');
    }
}
