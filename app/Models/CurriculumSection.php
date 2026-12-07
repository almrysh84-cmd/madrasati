<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** الشعب — إنشاء يدوي فقط. */
class CurriculumSection extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_sections';

    protected $fillable = ['tenant_id', 'grade_id', 'track_id', 'name', 'code'];

    public function grade()
    {
        return $this->belongsTo(CurriculumGrade::class, 'grade_id');
    }

    public function track()
    {
        return $this->belongsTo(CurriculumTrack::class, 'track_id');
    }
}
