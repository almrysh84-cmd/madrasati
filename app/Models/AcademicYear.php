<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Feature 10 — سنة دراسية.
 */
class AcademicYear extends Model
{
    use BelongsToTenant;

    // Feature 14: is_active (مفعّل) و is_closed (مغلق/مؤرشف) للمنظومة المنهجية.
    protected $fillable = ['name', 'start_date', 'end_date', 'is_current', 'is_active', 'is_closed'];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_current' => 'boolean',
        'is_active'  => 'boolean',
        'is_closed'  => 'boolean',
    ];

    /** السنة الحالية */
    public static function current(): ?self
    {
        return static::where('is_current', true)->first();
    }

    /** تعيين سنة كحالية وإلغاء الباقي */
    public function markCurrent(): void
    {
        \DB::transaction(function () {
            static::where('is_current', true)->update(['is_current' => false]);
            $this->update(['is_current' => true]);
        });
    }
}
