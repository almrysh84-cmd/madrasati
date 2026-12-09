<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // تسجيل خدمة الإشعارات في الوقت الفعلي (singleton)
        $this->app->singleton(
            \App\Services\RealTimeNotificationService::class,
            function ($app) {
                return new \App\Services\RealTimeNotificationService();
            }
        );

        // تسجيل خدمة التخزين المؤقت (singleton) - Feature 6
        $this->app->singleton(
            \App\Services\CacheService::class,
            function ($app) {
                return new \App\Services\CacheService();
            }
        );

        // تسجيل خدمة واتساب (singleton) - Feature 7
        $this->app->singleton(
            \App\Services\WhatsAppService::class,
            function ($app) {
                return new \App\Services\WhatsAppService();
            }
        );

        // ===== خدمات Pro =====
        $this->app->singleton(\App\Services\QuizService::class);
        $this->app->singleton(\App\Services\AnalyticsService::class);
        $this->app->singleton(\App\Services\PaymentService::class);
        $this->app->singleton(\App\Services\ImportExportService::class);
        $this->app->singleton(\App\Services\TeacherScopeService::class);

        // Feature 13 — Multi-School: خدمة تحديد المدرسة الحالية (singleton)
        $this->app->singleton(\App\Services\TenantManager::class);

        // سياق المدرسة للطلب/المهمة الحالية — يضبطه الـmiddleware/jobs/tests ويقرأه
        // trait BelongsToTenant. (scoped per request lifecycle)
        $this->app->scoped(\App\Services\TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Feature 13 — الأداء: كشف استعلامات N+1 في بيئة التطوير/الاختبار فقط.
        // يُسجّل تحذيراً عند الوصول البطيء لعلاقة غير محمَّلة، ليُصلَّح باستخدام with().
        if (!$this->app->isProduction()) {
            \Illuminate\Database\Eloquent\Model::preventLazyLoading(
                !config('app.allow_lazy_loading', false)
            );
        }

        // Register legacy toastr Blade directives for backward compatibility.
        // yoeunes/toastr v2 uses php-flasher which renders notifications
        // automatically via middleware. These directives were used in v1
        // to output CSS/JS/render HTML. In v2 they are no-ops (empty)
        // to prevent raw "@toastr_css" text from appearing on pages.
        Blade::directive('toastr_css', function ($expression) {
            return '';
        });
        Blade::directive('toastr_js', function ($expression) {
            return '';
        });
        Blade::directive('toastr_render', function ($expression) {
            return '';
        });

        // توجيه الصلاحيات: @perm('students') ... @endperm — يعرض المحتوى فقط إن كان
        // المستخدم الحالي (web guard) يملك الصلاحية. super_admin/null يجتاز دائماً.
        Blade::if('perm', function ($key) {
            $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
            return $user && $user->hasPermission($key);
        });

        // ===== مُنسّق رؤوس استيراد Excel: عربية → مفاتيح إنجليزية =====
        // قوالب الاستيراد تستخدم رؤوس عربية (مثل «البريد الإلكتروني *») لكن
        // مستوردات StudentsImport/TeachersImport/ParentsImport تقرأ بمفاتيح
        // إنجليزية (email، name_ar...). مُنسّق 'slug' الافتراضي يحذف العربية
        // (Str::slug يبقي ASCII فقط) فيُنتج مفاتيح فارغة → فشل كل قواعد التحقق
        // → آلاف الأخطاء. نسجّل مُنسّقاً يربط كل رأس عربي بمفتاحه الإنجليزي.
        $this->registerExcelArabicHeadingFormatter();
    }

    /**
     * تسجيل مُنسّق رؤوس Excel يربط الرؤوس العربية بالمفاتيح الإنجليزية
     * التي تتوقعها مستوردات الطلاب/المعلمين/أولياء الأمور.
     */
    private function registerExcelArabicHeadingFormatter(): void
    {
        $map = [
            // مشترك
            'البريد الإلكتروني' => 'email',
            'الاسم بالعربية'    => 'name_ar',
            'الاسم بالإنجليزية'  => 'name_en',
            'كلمة المرور'       => 'password',
            'الجنس'             => 'gender',
            // طلاب
            'الجنسية'           => 'nationality',
            'فصيلة الدم'        => 'blood_type',
            'تاريخ الميلاد'      => 'date_birth',
            'المرحلة'           => 'grade',
            'الصف'              => 'classroom',
            'الفصل'             => 'section',
            'بريد ولي الأمر'    => 'parent_email',
            'العام الدراسي'     => 'academic_year',
            // معلمون
            'التخصص'            => 'specialization',
            'تاريخ التعيين'     => 'joining_date',
            'العنوان'           => 'address',
            // أولياء أمور — الأب
            'اسم الأب'          => 'name_father',
            'رقم هوية الأب'     => 'national_id_father',
            'هاتف الأب'         => 'phone_father',
            'مهنة الأب'         => 'job_father',
            'جنسية الأب'        => 'nationality_father',
            'فصيلة دم الأب'     => 'blood_type_father',
            'ديانة الأب'        => 'religion_father',
            'عنوان الأب'        => 'address_father',
            // أولياء أمور — الأم
            'اسم الأم'          => 'name_mother',
            'رقم هوية الأم'     => 'national_id_mother',
            'هاتف الأم'         => 'phone_mother',
            'مهنة الأم'         => 'job_mother',
            'جنسية الأم'        => 'nationality_mother',
            'فصيلة دم الأم'     => 'blood_type_mother',
            'ديانة الأم'        => 'religion_mother',
        ];

        \Maatwebsite\Excel\Imports\HeadingRowFormatter::extend('arabic_map', function ($value) use ($map) {
            $v = trim((string)$value);
            // أزل علامة الحقل الإلزامي « *» واللاحقة بين قوسين « (...)»
            $v = preg_replace('/\s*\*+\s*/u', '', $v);
            $v = preg_replace('/\s*\([^)]*\)\s*/u', '', $v);
            $v = trim($v);
            if (isset($map[$v])) {
                return $map[$v];
            }
            // احتياط: slug للنص اللاتيني، أو القيمة المنظفة إن لم تكن لاتينية
            $slug = \Illuminate\Support\Str::slug($v);
            return $slug !== '' ? $slug : $v;
        });
        \Maatwebsite\Excel\Imports\HeadingRowFormatter::default('arabic_map');
    }
}