<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Feature 1 — استحقاق رسوم مُولَّد لطالب.
 * يربط نوع الرسوم بالطالب ويتتبع المدفوع/المتبقي والحالة (unpaid/partial/paid).
 */
class FeeAssignment extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'fee_type_id', 'student_id', 'Grade_id', 'Classroom_id', 'section_id',
        'academic_year', 'term', 'month', 'amount', 'paid_amount', 'status', 'due_date',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['fee_type_id', 'student_id', 'amount', 'paid_amount', 'status'])
            ->logOnlyDirty()
            ->useLogName('fee_assignment')
            ->setDescriptionForEvent(fn(string $e) => "تم {$e} استحقاق رسوم");
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'Grade_id');
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class, 'Classroom_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'fee_assignment_id');
    }

    /** نطاق: استحقاقات غير مدفوعة بالكامل */
    public function scopeUnsettled(Builder $q): Builder
    {
        return $q->whereIn('status', ['unpaid', 'partial']);
    }

    /** إعادة حساب الحالة بناءً على paid_amount — تُستدعى بعد كل دفعة */
    public function recalcStatus(): void
    {
        $paid = (float) $this->paid_amount;
        $total = (float) $this->amount;
        if ($paid <= 0) {
            $this->status = 'unpaid';
        } elseif ($paid >= $total) {
            $this->status = 'paid';
        } else {
            $this->status = 'partial';
        }
        $this->saveQuietly();
    }

    /** المبلغ المتبقي */
    public function getRemainingAttribute(): float
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }
}
