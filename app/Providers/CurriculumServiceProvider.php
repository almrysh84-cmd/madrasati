<?php

namespace App\Providers;

use App\Events\TenantCreated;
use App\Listeners\ApplyCurriculumOnTenantCreated;
use App\Services\Curriculum\ApplyCurriculumTemplateToSchool;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Feature 14 — يربط خدمة تطبيق القالب المنهجي بحدث إنشاء المدرسة،
 * ويسجّل الخدمة كـsingleton.
 */
class CurriculumServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ApplyCurriculumTemplateToSchool::class);
    }

    public function boot(): void
    {
        // متزامن (لا يُدفع للطابور) ليعمل ضمن DB::transaction للإنشاء.
        Event::listen(TenantCreated::class, ApplyCurriculumOnTenantCreated::class);
    }
}
