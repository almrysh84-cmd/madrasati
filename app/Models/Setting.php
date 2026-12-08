<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    /**
     * P0-9 fix: Mass Assignment — explicit $fillable.
     */
    protected $fillable = [
        'key', 'value', 'tenant_id',
    ];

}
