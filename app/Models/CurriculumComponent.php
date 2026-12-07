<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** أجزاء المادة (components_type=multi) — إنشاء يدوي فقط، لا تلقائي. */
class CurriculumComponent extends Model
{
    use BelongsToTenant;

    protected $table = 'curriculum_components';

    protected $fillable = ['tenant_id', 'curriculum_item_id', 'name', 'order', 'max_score'];

    protected $casts = ['max_score' => 'decimal:2'];

    public function item()
    {
        return $this->belongsTo(CurriculumItem::class, 'curriculum_item_id');
    }
}
