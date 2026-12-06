<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** مسارات الثانوية (علمي فقط — لا أدبي) — إنشاء يدوي فقط. */
class CurriculumTrack extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_tracks';

    protected $fillable = ['tenant_id', 'grade_id', 'name', 'code'];

    public function grade()
    {
        return $this->belongsTo(CurriculumGrade::class, 'grade_id');
    }

    public function sections()
    {
        return $this->hasMany(CurriculumSection::class, 'track_id');
    }
}
