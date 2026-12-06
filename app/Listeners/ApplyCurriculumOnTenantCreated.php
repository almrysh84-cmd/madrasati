<?php

namespace App\Listeners;

use App\Events\TenantCreated;
use App\Services\Curriculum\ApplyCurriculumTemplateToSchool;

/**
 * Feature 14 — يطبّق القالب المنهجي على المدرسة الجديدة (متزامن، ضمن المعاملة).
 */
class ApplyCurriculumOnTenantCreated
{
    public function __construct(private ApplyCurriculumTemplateToSchool $applier) {}

    public function handle(TenantCreated $event): void
    {
        $this->applier->apply($event->tenant);
    }
}
