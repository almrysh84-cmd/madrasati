<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** المراحل الدراسية (ابتدائية/إعدادية/ثانوية). tenant_id NULL = قالب مركزي. */
class CurriculumStage extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_stages';

    protected $fillable = ['tenant_id', 'name', 'code', 'order'];

    public function grades()
    {
        return $this->hasMany(CurriculumGrade::class, 'stage_id');
    }
}
