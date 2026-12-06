<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** بند قالب: مادة افتراضية لنطاق (مرحلة/صف). */
class CurriculumTemplateItem extends Model
{
    protected $table = 'curriculum_template_items';

    protected $fillable = ['template_id', 'stage_code', 'grade_code', 'band', 'subject_code', 'is_active_default'];

    protected $casts = ['is_active_default' => 'boolean'];

    public function template()
    {
        return $this->belongsTo(CurriculumTemplate::class, 'template_id');
    }
}
