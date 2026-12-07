<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** الصفوف داخل مرحلة. tenant_id NULL = قالب مركزي. */
class CurriculumGrade extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_grades';

    protected $fillable = ['tenant_id', 'stage_id', 'name', 'code', 'order'];

    public function stage()
    {
        return $this->belongsTo(CurriculumStage::class, 'stage_id');
    }

    public function tracks()
    {
        return $this->hasMany(CurriculumTrack::class, 'grade_id');
    }

    public function sections()
    {
        return $this->hasMany(CurriculumSection::class, 'grade_id');
    }
}
