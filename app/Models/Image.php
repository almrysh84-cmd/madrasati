<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Image extends Model
{
    use \App\Traits\BelongsToTenant;
    use HasFactory;
    public $fillable = ['filename', 'imageable_id', 'imageable_type', 'file_data', 'mime_type', 'file_size'];

    public function imageable()
    {
        return $this->morphTo();
    }
}
