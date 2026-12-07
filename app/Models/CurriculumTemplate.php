<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** قالب منهجي مركزي يُنسخ منه لكل مدرسة جديدة. */
class CurriculumTemplate extends Model
{
    protected $table = 'curriculum_templates';

    protected $fillable = ['name', 'version', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function items()
    {
        return $this->hasMany(CurriculumTemplateItem::class, 'template_id');
    }

    public static function default(): ?self
    {
        return static::where('is_default', true)->first();
    }
}
