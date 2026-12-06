<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use \App\Traits\BelongsToTenant;
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'must_change_password',
        'role',
        'is_active',
    ];

    // tenant_id محميّ (غير fillable) لمنع تزوير مدرسة المستخدم عبر mass assignment.
    // يُضبط صراحةً في UserController/SchoolController.

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * المدرسة (tenant) التي ينتمي إليها حساب الإدارة.
     */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
