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
            $ctx = app(\App\Services\TenantContext::class);
            $tenantId = $ctx->id();

            if ($ctx->isBypassed()) {
                // وضع صريح لتعطيل الـscope (سكربتات صيانة/ترحيل عبر نماذج).
                return;
            }
            if ($tenantId !== null) {
                $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
            } else {
                // FAIL-CLOSED: بلا سياق tenant موثوق لا نُرجع أي صفوف من أي مدرسة.
                // (سابقاً لم يُضاف where → تُرجع كل المدارس = تسريب.)
                // الاستعلامات المركزية المصرّح بها (super_admin) تستخدم
                // withoutGlobalScope('tenant') صراحةً فلا تتأثر.
                $builder->whereRaw('1 = 0');
            }
        });

        // تعيين tenant_id تلقائياً عند إنشاء سجل جديد
        static::creating(function (Model $model) {
            if ($model->tenant_id === null) {
                $ctx = app(\App\Services\TenantContext::class);
                $model->tenant_id = $ctx->id();
            }
        });
    }

    /**
     * يحلّ معرّف الـ tenant الحالي من سياق الطلب/المهمة (TenantContext singleton)
     * الذي يضبطه وسيط SetCurrentTenant قبل auth، أو المهام/الاختبارات صراحةً.
     *
     * لا نستخدم Auth::guard()->user() هنا إطلاقاً: النماذج User/Teacher/Student/
     * My_Parent نفسها تستخدم هذا الـ trait، فاسترجاع المستخدم يُفعّل الـglobal scope
     * الذي يستدعي resolveTenantId() مجدداً → تكرار لانهائي → استنفاد الذاكرة.
     */
    public static function resolveTenantId(): ?int
    {
        return app(\App\Services\TenantContext::class)->id();
    }
}