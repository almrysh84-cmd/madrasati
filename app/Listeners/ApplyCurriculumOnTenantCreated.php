<?php

namespace App\Listeners;

use App\Events\TenantCreated;
use App\Services\Curriculum\ApplyCurriculumTemplateToSchool;
use App\Services\Curriculum\ApplyOperationalDataToSchool;

/**
 * Feature 14 — يطبّق القالب المنهجي + البيانات التشغيلية على المدرسة الجديدة
 * (متزامن، ضمن المعاملة). هكذا تحصل كل مدرسة جديدة تلقائياً على:
 *   - المراحل (ابتدائي/إعدادي/ثانوي) والصفوف والفصول والمواد (جداول تشغيلية).
 *   - القالب المنهجي المركزي (curriculum_*).
 * دون الحاجة لإدخالها يدوياً — فهي ثابتة من جذر المشروع.
 */
class ApplyCurriculumOnTenantCreated
{
    public function __construct(
        private ApplyCurriculumTemplateToSchool $applier,
        private ApplyOperationalDataToSchool $operationalApplier,
    ) {}

    public function handle(TenantCreated $event): void
    {
        $this->applier->apply($event->tenant);
        $this->operationalApplier->apply($event->tenant);
    }
}
