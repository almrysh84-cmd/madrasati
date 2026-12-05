<?php

use App\Http\Controllers\Classrooms\ClassroomController;
use App\Models\Classroom;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Health check — مسار مضاد للرصاص لفحص صحة Render: يُرجع 200 دون أي DB/جلسة/tenant.
// يُسجَّل أولاً (قبل /) كي يُطابق فحص الصحة فوراً ويضمن بقاء النشر live حتى لو
// كان هناك خطأ وقت تشغيل في صفحات أخرى (نكتشفه لاحقاً من سجل stderr في الـdashboard).
Route::get('/health', function () {
    return response('ok', 200)->header('Content-Type', 'text/plain');
});

// TEMP (Vercel one-shot setup): minimal seed on Neon Postgres.
// Schema (migrate:fresh) already ran; this only seeds reference data + admin
// and links the admin user to the default tenant. Guarded by SETUP_KEY.
Route::get('/vercel-setup', function () {
    if (request()->query('key') !== env('SETUP_KEY')) {
        abort(403);
    }
    $log = [];
    try {
        $log[] = 'migrations already applied: ' . \DB::table('migrations')->count();
        foreach (['BloodTableSeeder','NationalitiesTableSeeder','ReligionTableSeeder','SpecializationTableSeeder','GenderTableSeeder','SettingsTableSeeder','UserTableSeeder'] as $cls) {
            \Artisan::call('db:seed', ['--class' => $cls, '--force' => true]);
            $log[] = "[seed $cls] OK";
        }
        $tenant = \DB::table('tenants')->where('is_active', true)->first();
        if ($tenant) {
            \DB::table('users')->whereNull('tenant_id')->update(['tenant_id' => $tenant->id, 'is_active' => true]);
            $log[] = "[link] users -> tenant #{$tenant->id}";
        }
        $admin = \DB::table('users')->where('email','khaled@example.com')->first();
        $log[] = 'admin user id=' . ($admin->id ?? 'NULL') . ' tenant_id=' . ($admin->tenant_id ?? 'NULL');
        $log[] = 'DONE. Admin login: khaled@example.com / 12345678 at /login/admin';
    } catch (\Throwable $e) {
        $log[] = 'ERROR: ' . get_class($e) . ' :: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
    }
    return response('<pre>' . htmlspecialchars(implode("\n", $log)) . '</pre>')
        ->header('Content-Type', 'text/html; charset=utf-8');
});

// TEMP diagnostic: isolate whether a Laravel Eloquent Tenant query hangs.
Route::get('/vercel-tenant', function () {
    if (request()->query('key') !== env('SETUP_KEY')) {
        abort(403);
    }
    $t = microtime(true);
    try {
        $name = \App\Models\Tenant::first()?->name ?? '(none)';
        return response('tenant=' . $name . ' in ' . round((microtime(true) - $t) * 1000) . 'ms')
            ->header('Content-Type', 'text/plain');
    } catch (\Throwable $e) {
        return response('ERR in ' . round((microtime(true) - $t) * 1000) . 'ms: ' . get_class($e) . ' :: ' . $e->getMessage())
            ->header('Content-Type', 'text/plain');
    }
});

// TEMP diagnostic: minimal blade view with @csrf only.
Route::get('/vercel-min', function () {
    return view('vercel_min');
});

// TEMP diagnostic: minimal login form (no CSS, no route('password.request'), no old()).
Route::get('/vercel-login-min/{type}', function ($type) {
    return view('vercel_login_min', ['type' => $type]);
});

// DIAGNOSTIC (مؤقت): يعرض auth.login (التي تُرجع 500 على /login/admin) مباشرة
// مع فرض debug ويلتقط الاستثناء برسالة + ملف + سطر + trace.
Route::get('/diag-login', function () {
    config(['app.debug' => true]);
    $type = 'admin';
    try {
        return view('auth.login', compact('type'));
    } catch (\Throwable $e) {
        return response('EXCEPTION: ' . get_class($e) . "\n" . $e->getMessage()
            . "\n" . $e->getFile() . ':' . $e->getLine()
            . "\n--- TRACE ---\n" . substr($e->getTraceAsString(), 0, 3500), 200)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }
});

// DIAGNOSTIC (مؤقت): يُفرغ أسطر ERROR/Exception من سجل Laravel.
Route::get('/diag-log', function () {
    $out = [];
    foreach (glob(storage_path('logs/laravel*.log')) ?: [storage_path('logs/laravel.log')] as $f) {
        if (is_file($f)) {
            $lines = file($f, FILE_IGNORE_NEW_LINES);
            $errs = array_values(array_filter($lines, fn($l) =>
                stripos($l, 'ERROR') !== false || stripos($l, 'Exception') !== false
                || stripos($l, 'Stack') !== false || preg_match('/\.php:\d+/', $l)
            ));
            $out[] = "=== $f (" . count($errs) . " error lines) ===\n" . implode("\n", array_slice($errs, -60));
        }
    }
    return response(implode("\n", $out) ?: 'no error lines', 200)
        ->header('Content-Type', 'text/plain; charset=utf-8');
});

Route::get('/', 'App\Http\Controllers\HomeController@index')->name('selection');


Route::group(['namespace' => 'App\Http\Controllers\Auth'], function () {

    Route::get('/login/{type}', 'LoginController@loginForm')->name('login.show');

    // P0-11 fix: throttle login to 5 attempts per minute per IP to prevent brute-force
    Route::post('/login', 'LoginController@login')->middleware('throttle:5,1')->name('login');

    Route::get('/logout/{type}', 'LoginController@logout')->name('logout');
});
 
//==============================Translate all pages============================
Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath', 'auth']
    ],
    function () {
        //==============================dashboard============================
        //Route::get('/', 'App\Http\Controllers\HomeController@index')->name('dashboard');
        Route::get('/dashboard', 'App\Http\Controllers\Dashboard\DashboardController@index')->name('dashboard');

        //==============================Chart Data API============================
        Route::get('/dashboard/chart-data', 'App\Http\Controllers\Dashboard\DashboardController@chartData')->name('dashboard.chartData');

        //==============================Notifications============================
        // Note: these routes are inside the 'auth' middleware group (admin guard).
        // But notifications are also needed by teacher/student/parent roles.
        // The NotificationController's repository checks all 4 guards, so the only
        // issue is the auth middleware rejecting non-admin users.
        // Solution: add a fallback set of routes inside the localized group with
        // a custom middleware that accepts ANY authenticated user.
        Route::group(['namespace' => 'App\Http\Controllers\Notification'], function () {
            Route::get('/notifications', 'NotificationController@index')->name('notifications.index');
            Route::post('/notifications/{id}/mark-as-read', 'NotificationController@markAsRead')->name('notifications.markAsRead');
            Route::post('/notifications/mark-all-as-read', 'NotificationController@markAllAsRead')->name('notifications.markAllAsRead');
            Route::delete('/notifications/{id}', 'NotificationController@destroy')->name('notifications.destroy');
            Route::get('/notifications/unread-count', 'NotificationController@unreadCount')->name('notifications.unreadCount');
        });

        //==============================Activity Log============================
        Route::group(['namespace' => 'App\Http\Controllers\ActivityLog'], function () {
            Route::get('/activity-log', 'ActivityLogController@index')->name('activitylog.index');
            Route::delete('/activity-log/{id}', 'ActivityLogController@destroy')->name('activitylog.destroy');
            Route::post('/activity-log/clear-all', 'ActivityLogController@clearAll')->name('activitylog.clearAll');
        });

        //==============================Announcements (Admin)============================
        Route::group(['namespace' => 'App\Http\Controllers\Announcements'], function () {
            Route::resource('announcements', 'AnnouncementController');
            Route::post('announcements/{id}/toggle-publish', 'AnnouncementController@togglePublish')->name('announcements.togglePublish');
            Route::get('announcements/role/{role}', 'AnnouncementController@forRole')->name('announcements.forRole');
        });

        //==============================WhatsApp Integration (Feature 7)============================
        Route::group(['namespace' => 'App\\Http\\Controllers\\WhatsApp'], function () {
            Route::get('whatsapp', 'WhatsAppController@index')->name('whatsapp.index');
            Route::get('whatsapp/settings', 'WhatsAppController@settings')->name('whatsapp.settings');
            Route::post('whatsapp/settings', 'WhatsAppController@updateSettings')->name('whatsapp.updateSettings');
            Route::post('whatsapp/send-bulk', 'WhatsAppController@sendBulk')->name('whatsapp.sendBulk');
            Route::get('whatsapp/logs', 'WhatsAppController@logs')->name('whatsapp.logs');
            Route::get('whatsapp/preview-recipients', 'WhatsAppController@previewRecipients')->name('whatsapp.previewRecipients');
        });

        //==============================Backup============================
        Route::group(['namespace' => 'App\\Http\\Controllers\\Backup'], function () {
            Route::get('/backup', 'BackupController@index')->name('backup.index');
            Route::post('/backup/create', 'BackupController@create')->name('backup.create');
            Route::get('/backup/download/{fileName}', 'BackupController@download')->name('backup.download');
            Route::delete('/backup/{fileName}', 'BackupController@delete')->name('backup.delete');
        });

        //==============================Grades============================
        Route::group(['namespace' => 'App\Http\Controllers\Grades'], function () {
            Route::resource('Grades', 'GradeController');
        });

        //==============================Classrooms============================
        Route::group(['namespace' => 'App\Http\Controllers\Classrooms'], function () {
            Route::resource('Classrooms', 'ClassroomController');

            Route::post('delete_all', 'ClassroomController@delete_all')->name('delete_all');

            Route::post('Filter_Classes', 'ClassroomController@Filter_Classes')->name('Filter_Classes');
        });

        //==============================Sections============================
        Route::group(['namespace' => 'App\Http\Controllers\Sections'], function () {

            Route::resource('Sections', 'SectionController');

            Route::get('/classes/{id}', 'SectionController@getclasses');
        });


        //==============================Parents============================
        Route::view('add_parent', 'livewire.show_Form')->name('add_parent');

        //==============================Teachers============================
        Route::group(['namespace' => 'App\Http\Controllers\Teachers'], function () {

            Route::resource('Teachers', 'TeacherController');
        });
        //==============================Students============================
        Route::group(['namespace' => 'App\Http\Controllers\Students'], function () {

            Route::resource('Students', 'StudentController');
            Route::get('indirect_admin', 'OnlineClasseController@indirectCreate')->name('indirect.create');
            Route::post('indirect_admin', 'OnlineClasseController@storeIndirect')->name('indirect.store');
            Route::resource('online_classes', 'OnlineClasseController');
            Route::resource('Promotion', 'PromotionController');
            Route::resource('Graduated', 'GraduatedController');
            Route::resource('Fees', 'FeesController');
            Route::resource('Fees_Invoices', 'FeesInvoicesController')->except(['create']);
            Route::resource('receipt_students', 'ReceiptStudentsController');
            Route::resource('ProcessingFee', 'ProcessingFeeController');
            Route::resource('Payment_students', 'PaymentController');
            Route::resource('Attendance', 'AttendanceController')->except(['create']);

            Route::get('download_file/{filename}', 'LibraryController@downloadAttachment')->name('downloadAttachment');
            Route::resource('library', 'LibraryController');



            Route::post('Upload_attachment', 'StudentController@Upload_attachment')->name('Upload_attachment');
            Route::get('Download_attachment/{studentsname}/{filename}', 'StudentController@Download_attachment')->name('Download_attachment');
            Route::post('Delete_attachment', 'StudentController@Delete_attachment')->name('Delete_attachment');

            // ==================== محرك الترقية التلقائية (Auto Promotion Engine) ====================
            Route::get('auto_promotion', 'AutoPromotionController@index')->name('auto_promotion.index');
            Route::get('auto_promotion/logs', 'AutoPromotionController@logs')->name('auto_promotion.logs');
            Route::get('auto_promotion/review', 'AutoPromotionController@review')->name('auto_promotion.review');
            Route::get('auto_promotion/findCandidates', 'AutoPromotionController@findCandidates')->name('auto_promotion.findCandidates');
            Route::post('auto_promotion/trigger', 'AutoPromotionController@trigger')->name('auto_promotion.trigger');
            Route::post('auto_promotion/approve/{id}', 'AutoPromotionController@approve')->name('auto_promotion.approve');
            Route::post('auto_promotion/reject', 'AutoPromotionController@reject')->name('auto_promotion.reject');
            Route::post('auto_promotion/approveAll', 'AutoPromotionController@approveAll')->name('auto_promotion.approveAll');
            Route::post('auto_promotion/executeApproved', 'AutoPromotionController@executeApproved')->name('auto_promotion.executeApproved');
            Route::post('auto_promotion/reverse/{id}', 'AutoPromotionController@reverse')->name('auto_promotion.reverse');
        });

        //==============================Subjects============================
        Route::group(['namespace' => 'App\Http\Controllers\Subjects'], function () {
            Route::resource('subjects', 'SubjectController');
        });

        //==============================Quizzes============================
        Route::group(['namespace' => 'App\Http\Controllers\Quizzes'], function () {
            Route::resource('Quizzes', 'QuizzController');
        });

        //==============================questions============================
        Route::group(['namespace' => 'App\Http\Controllers\Questions'], function () {
            Route::resource('Questions', 'QuestionController');
        });

        //==============================Setting============================
        Route::resource('settings', 'App\Http\Controllers\SettingController');

        // ==================== إدارة أولياء الأمور (Parent Management) ====================
        Route::group(['namespace' => 'App\Http\Controllers\Admin'], function () {
            Route::get('admin/parents', 'ParentManagementController@index')->name('admin.parents.index');
            Route::post('admin/parents/link-child', 'ParentManagementController@linkChild')->name('admin.parents.linkChild');
            Route::delete('admin/parents/unlink-child/{studentId}', 'ParentManagementController@unlinkChild')->name('admin.parents.unlinkChild');
            Route::get('admin/parents/{parentId}/children', 'ParentManagementController@getChildren')->name('admin.parents.children');
        });

        // ==================== لوحة التحليلات المتقدمة (Analytics Dashboard) ====================
        Route::get('/analytics', function (\App\Services\AnalyticsService $analytics) {
            $stats = $analytics->dashboardStats();
            $studentsByGrade = $analytics->studentsByGrade();
            $attendanceTrend = $analytics->attendanceTrend(30);
            $topStudents = $analytics->topStudents(10);
            $financial = $analytics->financialReport();
            $subjectAverages = $analytics->subjectAverages();
            return view('pages.admin.analytics', compact('stats', 'studentsByGrade', 'attendanceTrend', 'topStudents', 'financial', 'subjectAverages'));
        })->name('analytics.dashboard');

        //==============================Excel استيراد وتصدير============================
        Route::group(['namespace' => 'App\Http\Controllers\Excel'], function () {
            Route::get('excel', 'ExcelController@index')->name('excel.index');
            Route::post('excel/import/students', 'ExcelController@importStudents')->name('excel.importStudents');
            Route::post('excel/import/teachers', 'ExcelController@importTeachers')->name('excel.importTeachers');
            Route::post('excel/import/grades', 'ExcelController@importGrades')->name('excel.importGrades');
            Route::post('excel/import/attendance', 'ExcelController@importAttendance')->name('excel.importAttendance');
            Route::get('excel/export/students', 'ExcelController@exportStudents')->name('excel.exportStudents');
            Route::get('excel/export/teachers', 'ExcelController@exportTeachers')->name('excel.exportTeachers');
            Route::get('excel/export/grades', 'ExcelController@exportGrades')->name('excel.exportGrades');
            Route::get('excel/export/attendance', 'ExcelController@exportAttendance')->name('excel.exportAttendance');
            Route::get('excel/errors/{filename}', 'ExcelController@downloadErrors')->name('excel.downloadErrors');
        });

        //==============================PDF طباعة التقارير============================
        Route::group(['namespace' => 'App\Http\Controllers\Pdf'], function () {
            Route::get('pdf/class-roster/{section_id}', 'PdfController@classRoster')->name('pdf.classRoster');
            Route::get('pdf/final-results/{student_id}', 'PdfController@finalResults')->name('pdf.finalResults');
            Route::get('pdf/fee-invoice/{invoice_id}', 'PdfController@feeInvoice')->name('pdf.feeInvoice');
            Route::get('pdf/receipt/{receipt_id}', 'PdfController@receipt')->name('pdf.receipt');
            Route::get('pdf/processing-fee/{processing_fee_id}', 'PdfController@processingFee')->name('pdf.processingFee');
            Route::get('pdf/payment/{payment_id}', 'PdfController@payment')->name('pdf.payment');
            Route::get('pdf/attendance-matrix', 'PdfController@attendanceMatrix')->name('pdf.attendanceMatrix');
        });

        //============================== المدارس (Multi-School) =====================
        Route::group(['middleware' => ['role:super_admin']], function () {
            Route::get('schools', [\App\Http\Controllers\SchoolController::class, 'index'])->name('schools.index');
            Route::get('schools/create', [\App\Http\Controllers\SchoolController::class, 'create'])->name('schools.create');
            Route::post('schools', [\App\Http\Controllers\SchoolController::class, 'store'])->name('schools.store');
            Route::get('schools/{school}/edit', [\App\Http\Controllers\SchoolController::class, 'edit'])->name('schools.edit');
            Route::put('schools/{school}', [\App\Http\Controllers\SchoolController::class, 'update'])->name('schools.update');
            Route::post('schools/{school}/toggle', [\App\Http\Controllers\SchoolController::class, 'toggle'])->name('schools.toggle');
            Route::get('schools/{school}/switch', [\App\Http\Controllers\SchoolController::class, 'switch'])->name('schools.switch');
        });

        //============================== المستخدمون والصلاحيات =====================
        Route::group(['middleware' => ['role:super_admin']], function () {
            Route::get('users', [\App\Http\Controllers\UserController::class, 'index'])->name('users.index');
            Route::get('users/create', [\App\Http\Controllers\UserController::class, 'create'])->name('users.create');
            Route::post('users', [\App\Http\Controllers\UserController::class, 'store'])->name('users.store');
            Route::get('users/{user}/edit', [\App\Http\Controllers\UserController::class, 'edit'])->name('users.edit');
            Route::put('users/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
            Route::post('users/{user}/toggle', [\App\Http\Controllers\UserController::class, 'toggle'])->name('users.toggle');
            Route::post('users/{user}/password', [\App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.password');
            Route::delete('users/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('users.destroy');
        });
    }
);