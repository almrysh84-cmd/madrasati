<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * نسخة احتياطية مخزّنة في قاعدة البيانات (serverless-safe).
 *
 * النسخة = تفريغ SQL مضغوط (gzip) لكل جداول البيانات، يُحفظ في عمود file_data.
 * لا يستخدم BelongsToTenant عمداً: النسخة شاملة لكل قاعدة البيانات (كل المدارس)
 * لأنها ميزة مدير النظام (super_admin).
 */
class Backup extends Model
{
    protected $table = 'backups';

    protected $fillable = ['name', 'filename', 'size', 'file_data', 'rows', 'tables'];

    /** binary columns must be cast to ensure proper handling */
    protected $casts = [
        'size'  => 'integer',
        'rows'  => 'integer',
        'tables'=> 'integer',
    ];
}
