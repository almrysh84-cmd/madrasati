<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * البند المنهجي: ربط مادة بصف/فصل/مسار/عام. الجدول المحوري للمنهج.
 * كل صف له بنوده المستقلة لكل فصل — لا وراثة بين الفصل الأول والثاني.
 */
class CurriculumItem extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_items';

    protected $fillable = [
        'tenant_id', 'academic_year_id', 'term_id', 'grade_id', 'track_id',
        'subject_id', 'is_active', 'components_type', 'notes',
    ];

    protected $casts = [
        'is_active'       => 'boolean',
        'components_type' => 'string',
    ];

    public function subject()
    {
        return $this->belongsTo(CurriculumSubject::class, 'subject_id');
    }

    public function grade()
    {
        return $this->belongsTo(CurriculumGrade::class, 'grade_id');
    }

    public function track()
    {
        return $this->belongsTo(CurriculumTrack::class, 'track_id');
    }

    public function term()
    {
        return $this->belongsTo(CurriculumTerm::class, 'term_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function components()
    {
        return $this->hasMany(CurriculumComponent::class, 'curriculum_item_id')->orderBy('order');
    }
}
