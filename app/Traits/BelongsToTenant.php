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
     * يحلّ معرّف الـ tenant الحالي.
     *
     * المصادر بالترتيب:
     *  1) $forcedTenantId (للـCLI/seeders/queue jobs).
     *  2) session('tenant_id') — يضبطه وسيط SetCurrentTenant على كل طلب web قبل
     *     تشغيل وسيط auth، لذا يتوفر قبل استرجاع المستخدم.
     *
     * لا نستخدم Auth::guard()->user() هنا إطلاقاً: النماذج User/Teacher/Student/
     * My_Parent نفسها تستخدم هذا الـ trait، فاسترجاع المستخدم يُفعّل الـglobal scope
     * الذي يستدعي resolveTenantId() الذي يستدعي Auth::user() الذي يسترجع المستخدم
     * مجدداً → تكرار لانهائي → استنفاد الذاكرة (OOM fatal). (كان هذا سبب تعليق/قتل
     * /dashboard وكل صفحة خلف auth.)
     */
    public static function resolveTenantId(): ?int
    {
        // أولوية قصوى: قيمة مفروضة برمجياً (للـCLI/seeders/queue jobs).
        if (static::$forcedTenantId !== null) {
            return static::$forcedTenantId;
        }

        // CLI / queue بلا جلسة: أعِد null ليدع السكربت يضبط tenant_id صراحةً.
        if (app()->runningInConsole()) {
            return null;
        }

        // الطلب العادي: اقرأ من الجلسة (ضبطها SetCurrentTenant قبل auth).
        try {
            $session = session();
            if ($session && $session->has('tenant_id')) {
                return (int) $session->get('tenant_id');
            }
        } catch (\Throwable $e) {
            // session() قد لا تكون متاحة في سياقات نادرة — تجاهل.
        }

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
