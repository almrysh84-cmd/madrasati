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

// Health check — مسار مضاد للرصاص لفحص الصحة: يُرجع 200 دون أي DB/جلسة/tenant.
// يُسجَّل أولاً (قبل /) كي يُطابق فحص الصحة فوراً ويضمن بقاء النشر live.
Route::get('/health', \App\Http\Controllers\HealthController::class);

Route::get('/', 'App\Http\Controllers\HomeController@index')->name('selection');


Route::group(['namespace' => 'App\Http\Controllers\Auth'], function () {

    Route::get('/login/{type}', 'LoginController@loginForm')->name('login.show');

    // P0-11 fix: throttle login to 5 attempts per minute per IP to prevent brute-force
    Route::post('/login', 'LoginController@login')->middleware('throttle:5,1')->name('login');

    Route::get('/logout/{type}', 'LoginController@logout')->name('logout');

    // قاعدة 5: إجبار تغيير كلمة المرور المؤقتة عند أول دخول
    Route::get('/password/change', [\App\Http\Controllers\Auth\PasswordChangeController::class, 'show'])
        ->middleware('auth')->name('password.change.show');
    Route::post('/password/change', [\App\Http\Controllers\Auth\PasswordChangeController::class, 'update'])
        ->middleware('auth')->name('password.change.update');
});

//============================== المدارس: روابط عامة خاصة بكل مدرسة =====================
// مسار عام (بلا auth) لكل مدرسة: الروابط المختصرة /{slug} و /{slug}/login/{type}
// تحمل اسم المدرسة فقط (دون /school/). الإصدارات القديمة /school/{slug}... تُعيد
// التوجيه للنمط المختصر للحفاظ على التوافق الخلفي. TenantManager.slugFromPath()
// لا يطابق النمط المختصر، لكن landing()/loginForm() تضبطان session('tenant_id').
Route::get('/{slug}/login/{type}', [\App\Http\Controllers\SchoolController::class, 'loginForm'])
    ->where('slug', '[a-z0-9][a-z0-9-]*')
    ->name('schools.login');
Route::get('/school/{slug}', fn (string $slug) => redirect('/' . $slug, 301))
    ->where('slug', '[a-z0-9][a-z0-9-]*');
Route::get('/school/{slug}/login/{type}', fn (string $slug, string $type) => redirect('/' . $slug . '/login/' . $type, 301))
    ->where('slug', '[a-z0-9][a-z0-9-]*');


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

        //==============================Calendar Events API (plain JS, no Livewire)====
        Route::get('/dashboard/events', 'App\Http\Controllers\Dashboard\DashboardController@events')->name('dashboard.events');
        Route::post('/dashboard/events', 'App\Http\Controllers\Dashboard\DashboardController@events')->middleware('throttle:30,1');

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
            Route::get('announcements/{id}/download', 'AnnouncementController@downloadAttachment')->name('announcements.download');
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
            Route::get('/backup/download/{fileName}', 'BackupController@download')->name('backup.download')->where('fileName', '.*');
            Route::delete('/backup/{fileName}', 'BackupController@delete')->name('backup.delete')->where('fileName', '.*');
        });

        //==============================Grades============================
        Route::group(['namespace' => 'App\Http\Controllers\Grades'], function () {
            Route::resource('Grades', 'GradeController');
        });

        //==============================Feature 14: خطة المنهج============================
        // شاشات Livewire مقيّدة بـtenant_id (global scope) + صلاحيات في الخادم.
        Route::view('/curriculum', 'pages.curriculum.index')->name('curriculum.index');
        Route::get('/curriculum/years', \App\Livewire\ManageAcademicYears::class)->name('curriculum.years');
        Route::get('/curriculum/subjects', \App\Livewire\ManageSubjects::class)->name('curriculum.subjects');
        Route::get('/curriculum/items', \App\Livewire\ManageCurriculumItems::class)->name('curriculum.items');
        Route::get('/curriculum/cascade', \App\Livewire\CascadeSubjectPicker::class)->name('curriculum.cascade');
        Route::get('/curriculum/apply', \App\Livewire\ApplyTemplate::class)
            ->middleware('role:super_admin')->name('curriculum.apply');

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
            Route::get('Download_attachment/{studentId}/{filename}', 'StudentController@Download_attachment')->name('Download_attachment');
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
        Route::get('/analytics', [\App\Http\Controllers\Dashboard\DashboardController::class, 'analytics'])->name('analytics.dashboard');

        //==============================Excel استيراد وتصدير============================
        Route::group(['namespace' => 'App\Http\Controllers\Excel'], function () {
            Route::get('excel', 'ExcelController@index')->name('excel.index');
            Route::post('excel/import/students', 'ExcelController@importStudents')->name('excel.importStudents');
            Route::post('excel/import/teachers', 'ExcelController@importTeachers')->name('excel.importTeachers');
            Route::post('excel/import/parents', 'ExcelController@importParents')->name('excel.importParents');
            Route::post('excel/import/grades', 'ExcelController@importGrades')->name('excel.importGrades');
            Route::post('excel/import/attendance', 'ExcelController@importAttendance')->name('excel.importAttendance');
            Route::get('excel/template/{type}', 'ExcelController@downloadTemplate')->name('excel.template');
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
        // قصر القسم على مركز القيادة (المدرسة الافتراضية، slug='default') فقط:
        // لا يظهر/يعمل إلا للمدير العام داخل المدرسة الافتراضية، فلا يستطيع مديرو
        // المدارس الأخرى أو أي عضو رؤيته أو تشغيله.
        Route::group(['middleware' => ['role:super_admin', 'command.center']], function () {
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

// ==================== المسار المختصر للبوابة: /{slug} ====================
// يُسجَّل أخيراً (بعد كل المسارات الصريحة) كي يفوز أي مسار معرّف (login/dashboard/
// admin/...) ولا يلتقطه. يحوّل /tawfeek إلى بوابة المدرسة بدل /school/tawfeek.
// يحافظ على regex ضيق (حروف صغيرة/أرقام/واصلة)؛ المدرسة غير الموجودة → 404.
Route::get('/{slug}', [\App\Http\Controllers\SchoolController::class, 'landing'])
    ->where('slug', '[a-z0-9][a-z0-9-]*')
    ->name('schools.short');