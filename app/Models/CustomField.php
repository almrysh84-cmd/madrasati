<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Feature 5 — تعريف حقل مخصص.
 */
class CustomField extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'applies_to', 'label_ar', 'label_en', 'key', 'type',
        'options', 'sort_order', 'is_required', 'is_active',
    ];

    protected $casts = [
        'options' => 'array', 'is_required' => 'boolean',
        'is_active' => 'boolean', 'sort_order' => 'integer',
    ];

    public function values()
    {
        return $this->hasMany(CustomFieldValue::class, 'custom_field_id');
    }

    public function getLabelAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->label_ar : ($this->label_en ?: $this->label_ar);
    }
}
