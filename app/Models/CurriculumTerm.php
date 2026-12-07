<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** الفصل الدراسي داخل عام. */
class CurriculumTerm extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_terms';

    protected $fillable = ['tenant_id', 'academic_year_id', 'name', 'start_date', 'end_date', 'is_active', 'order'];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_active'  => 'boolean',
    ];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
}
