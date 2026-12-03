<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Feature 13 + قاعدة 5 — عزل كل استعلام بـ tenant_id.
 *
 * أي Model يستخدم هذا الـ trait يُفلتر تلقائياً حسب tenant_id الخاص بالمستخدم الحالي
 * عبر global scope، فلا يمكن للطلب في tenant آخر رؤية بيانات tenant آخر.
 *
 * الاستخدام:
 *   class FeeType extends Model { use \App\Traits\BelongsToTenant; ... }
 *
 * ملاحظة: الجداول التي لا تحوي tenant_id (مثل الجداول المرجعية العامة) لا تستخدم هذا الـ trait.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $tenantId = static::resolveTenantId();
            if ($tenantId !== null) {
                $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
            }
        });

        // تعيين tenant_id تلقائياً عند إنشاء سجل جديد
        static::creating(function (Model $model) {
            if ($model->tenant_id === null) {
                $model->tenant_id = static::resolveTenantId();
            }
        });
    }

    /**
     * يحلّ معرّف الـ tenant الحالي من المستخدم المسجَّل (User/Teacher/Student/My_Parent).
     * كل من هذه النماذج قد يحمل tenant_id؛ نعود بأول قيمة موجودة.
     */
    public static function resolveTenantId(): ?int
    {
        // أولوية قصوى: قيمة مفروضة برمجياً (للـCLI/seeders/queue jobs).
        if (static::$forcedTenantId !== null) {
            return static::$forcedTenantId;
        }
        foreach (['web','teacher','student','parent'] as $guard) {
            $user = Auth::guard($guard)->user();
            if ($user && isset($user->tenant_id)) {
                return (int) $user->tenant_id;
            }
        }
        // عند التشغيل من CLI/Queue بلا جلسة (مثل الـ seeders)، أعِد null ليدع السكربت يضبطه صراحةً.
        return null;
    }

    /**
     * قيمة مفروضة للـtenant (تُستخدم في الـseeders/jobs بلا جلسة).
     * اضبطها ثم استدعِ null لإلغائها.
     */
    protected static ?int $forcedTenantId = null;

    public static function forceTenant(?int $id): void
    {
        static::$forcedTenantId = $id;
    }
}
