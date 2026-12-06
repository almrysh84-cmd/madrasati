<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** دليل المواد المركزي. tenant_id NULL = قالب مركزي؛ النسخة لكل مدرسة بـtenant_id. */
class CurriculumSubject extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_subjects';

    protected $fillable = ['tenant_id', 'name', 'code', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
