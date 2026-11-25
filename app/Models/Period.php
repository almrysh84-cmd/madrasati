<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Feature 3 — فترة حصة قابلة للتخصيص لكل مرحلة.
 */
class Period extends Model
{
    use BelongsToTenant;

    protected $fillable = ['Grade_id', 'number', 'start_time', 'end_time', 'is_break', 'name_ar'];

    protected $casts = ['is_break' => 'boolean', 'number' => 'integer'];

    public function grade()
    {
        return $this->belongsTo(Grade::class, 'Grade_id');
    }

    public function timetables()
    {
        return $this->hasMany(Timetable::class, 'period_id');
    }
}
