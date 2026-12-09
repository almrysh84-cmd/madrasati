<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeworkQuestion extends Model
{
    use HasFactory;

    /**
     * P0-9 fix: Mass Assignment — explicit $fillable.
     * يشمل الآن نوع السؤال + الخيارات + الإجابة الصحيحة (JSON) للتصحيح التفاعلي.
     */
    protected $fillable = [
        'homework_id', 'title', 'question_type',
        'answers', 'options_json', 'right_answer', 'correct_answers_json',
        'score',
    ];

    protected $casts = [
        'options_json'         => 'array',
        'correct_answers_json' => 'array',
    ];

    // جلب الواجب المرتبط بالسؤال
    public function homework()
    {
        return $this->belongsTo('App\Models\Homework', 'homework_id');
    }

    /**
     * خيارات السؤال كـarray موحّدة:
     *  - true_false → ['صح','خطأ']
     *  - options_json إن وُجد
     *  - وإلا من الحقل answers مفصولة بـ" - " (توافق مع البيانات القديمة)
     */
    public function getOptionsArrayAttribute(): array
    {
        if ($this->question_type === 'true_false') {
            return ['صح', 'خطأ'];
        }
        if (!empty($this->options_json) && is_array($this->options_json)) {
            return array_values($this->options_json);
        }
        return array_values(array_filter(array_map('trim', explode(' - ', (string) $this->answers))));
    }

    /** الإجابات الصحيحة كـarray (لمطابقة التصحيح الآلي) */
    public function getCorrectArrayAttribute(): array
    {
        if (!empty($this->correct_answers_json) && is_array($this->correct_answers_json)) {
            return array_map('strval', $this->correct_answers_json);
        }
        $ra = trim((string) $this->right_answer);
        return $ra === '' ? [] : [$ra];
    }
}
