<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    // ملاحظة: User لا يستخدم BelongsToTenant. نموذج الهوية (المصادقة) يجب أن
    // يُسترجع عبر كل المدارس (Auth::user() / User::find) دون fail-closed، وإلا
    // نشأت دائرة: استرجاع المستخدم يحتاج TenantContext المستمد من المستخدم نفسه.
    // الإدارة المركزية (UserController) تستخدم withoutGlobalScope صراحةً؛ وكل
    // استعلامات بيانات المدارس تمر عبر النماذج المُصفّاة (Student/Teacher/...).
    use HasApiTokens, HasFactory, Notifiable;

    // تطبيع البريد لحالة صغيرة عند الحفظ، كي يطابق البحث في Postgres (الحسّاس
    // لحالة الأحرف) مهما كانت حالة الإدخال. يمنع فشل دخول بسبب حالة الأحرف.
    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = $value !== null ? mb_strtolower(trim($value), 'UTF-8') : $value;
    }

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
        'permissions',
    ];

    // tenant_id محميّ (غير fillable) لمنع تزوير مدرسة المستخدم عبر mass assignment.
    // يُضبط صراحةً في UserController/SchoolController.

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'permissions' => 'array',
    ];

    /**
     * فحص صلاحية: super_admin يجتاز دائماً؛ null = صلاحيات كاملة (توافق الحسابات
     * الحالية)؛ وإلا يلزم أن يكون المفتاح ضمن permissions.
     */
    public function hasPermission(string $key): bool
    {
        if (($this->role ?? 'admin') === 'super_admin') {
            return true;
        }
        $perms = $this->permissions;
        if ($perms === null || $perms === []) {
            return true; // لم تُحدّد صلاحيات → وصول كامل (افتراضي).
        }
        return in_array($key, $perms, true);
    }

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
