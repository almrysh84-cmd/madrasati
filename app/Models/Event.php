<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;
    use \App\Traits\BelongsToTenant;

    protected $fillable = ['title', 'start', 'tenant_id'];
}
