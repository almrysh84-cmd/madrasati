<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Feature 5 — قيمة حقل مخصص لسجل (polymorphic).
 */
class CustomFieldValue extends Model
{
    use BelongsToTenant;

    protected $fillable = ['custom_field_id', 'model_type', 'model_id', 'value'];

    public function field()
    {
        return $this->belongsTo(CustomField::class, 'custom_field_id');
    }
}
