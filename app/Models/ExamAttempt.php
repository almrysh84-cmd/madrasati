<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * محاولة طالب في اختبار — تُنشأ عند ضغط "بدء الاختبار" وتحمل Snapshot
 * لترتيب الأسئلة/الخيارات الخاص بها، وسجل التدقيق وتقدّم الطالب الحيّ.
 */
class ExamAttempt extends Model
{
    use \App\Traits\BelongsToTenant;

    protected $fillable = [
        'quizze_id', 'student_id', 'attempt_number', 'status',
        'question_order', 'option_order', 'exit_count', 'last_exit_at',
        'last_seen_at', 'progress_json', 'audit_log', 'extended_seconds',
        'started_at', 'submitted_at', 'score',
    ];

    protected $casts = [
        'question_order'   => 'array',
        'option_order'     => 'array',
        'progress_json'    => 'array',
        'audit_log'        => 'array',
        'extended_seconds' => 'integer',
        'exit_count'       => 'integer',
        'attempt_number'   => 'integer',
        'started_at'       => 'datetime',
        'submitted_at'     => 'datetime',
        'last_exit_at'     => 'datetime',
        'last_seen_at'     => 'datetime',
        'score'            => 'decimal:2',
    ];

    public function quizze()
    {
        return $this->belongsTo('App\Models\Quizze', 'quizze_id');
    }

    public function student()
    {
        return $this->belongsTo('App\Models\Student', 'student_id');
    }

    public function degree()
    {
        return $this->hasOne('App\Models\Degree', 'attempt_id');
    }

    /**
     * إلحاق حدث بسجل التدقيق (أحداث الخروج، الموافقة على الكاميرا، الإجراءات الإدارية...)
     * نحصر السجل بآخر 200 حدث لتفادي التضخم.
     */
    public function logEvent(string $type, array $meta = []): void
    {
        $log = is_array($this->audit_log) ? $this->audit_log : [];
        $log[] = ['t' => $type, 'at' => now()->toDateTimeString(), 'm' => $meta];
        $this->audit_log = array_slice($log, -200);
        $this->save();
    }
}
