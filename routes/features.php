<?php

/**
 * |--------------------------------------------------------------------------
 * | routes/features.php — مسارات الميزات الجديدة (13 ميزة)
 * |--------------------------------------------------------------------------
 * | مسارات مُجمَّعة لكل ميزات المرحلة الثانية. كلها داخل مجموعة مُعرَّبة محلية
 * | (LaravelLocalization) مع middleware مصادقة، وعزل tenant تلقائي عبر النماذج.
 * | يُسجَّل هذا الملف في RouteServiceProvider::boot().
 */

use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath', 'auth'],
    ],
    function () {

        // ============================== Feature 1 — الرسوم المتقدمة ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Admin', 'prefix' => 'fees-advanced'], function () {
            Route::get('/', 'AdvancedFeeController@index')->name('fees-advanced.index');
            Route::get('/statement/{student}', 'AdvancedFeeController@statement')->name('fees-advanced.statement');
            Route::get('/assignments/{student}', 'AdvancedFeeController@assignments')->name('fees-advanced.assignments');
        });

        // ============================== Feature 2 — الانضباط والسلوك ==============================
        Route::get('/violations/record', fn() => view('pages.violations.record'))->name('violations.record');
        Route::get('/violations/report', [\App\Http\Controllers\Admin\ViolationReportController::class, 'report'])
            ->name('violations.report');

        // ============================== Feature 3 — جدول الحصص ==============================
        Route::get('/timetable', fn() => view('pages.timetable.grid'))->name('timetable.index');
        Route::get('/timetable/pdf', [\App\Http\Controllers\Admin\TimetableController::class, 'pdf'])->name('timetable.pdf');

        // ============================== Feature — مراجعة مبررات الغياب + التقرير الشهري ==============================
        Route::get('/attendance/excuses', [\App\Http\Controllers\Admin\AttendanceExcuseController::class, 'index'])->name('attendance.excuses');
        Route::post('/attendance/excuses/{attendance}/review', [\App\Http\Controllers\Admin\AttendanceExcuseController::class, 'review'])->name('attendance.excuses.review');
        Route::get('/attendance/monthly-report', [\App\Http\Controllers\Admin\AttendanceExcuseController::class, 'monthly'])->name('attendance.monthly');

        // ============================== Feature 4 — بوابة ولي الأمر ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Parents', 'middleware' => ['auth:parent']], function () {
            Route::get('/parent/portal', 'PortalController@dashboard')->name('parent.portal');
            Route::get('/parent/fees', 'PortalController@dashboard')->name('parent.fees');
            Route::get('/parent/violations', 'PortalController@violations')->name('parent.violations');
            Route::get('/parent/student/{student}', 'PortalController@studentDetail')->name('parent.student.detail');
        });

        // ============================== Feature 5 — الحقول المخصصة ==============================
        Route::get('/custom-fields', fn() => view('pages.custom-fields.manage'))->name('custom-fields.index');

        // ============================== Feature 6 — سجل الدرجات التراكمي ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Admin', 'prefix' => 'transcript'], function () {
            Route::get('/{student}', 'TranscriptController@show')->name('transcript.show');
            Route::get('/{student}/pdf', 'TranscriptController@pdf')->name('transcript.pdf');
            Route::post('/bulk', 'TranscriptController@bulk')->name('transcript.bulk');
        });

        // ============================== Feature 7 — تقارير PDF جماعية ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Admin', 'prefix' => 'reports'], function () {
            Route::get('/bulk', 'BulkReportController@form')->name('reports.bulk.form');
            Route::post('/bulk', 'BulkReportController@generate')->name('reports.bulk.generate');
            Route::get('/download/{filename}', 'BulkReportController@download')->where('filename', '.+')->name('reports.download');
        });

        // ============================== Feature 8 — الإشعارات الداخلية ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Notification', 'middleware' => ['auth.any']], function () {
            Route::get('/notifications/all', 'NotificationCenterController@index')->name('notifications.all');
            Route::post('/notifications/{id}/read', 'NotificationCenterController@markRead')->name('notifications.markRead');
            Route::post('/notifications/mark-all-read', 'NotificationCenterController@markAllRead')->name('notifications.markAllRead');
            Route::get('/notifications/preferences', 'NotificationCenterController@preferences')->name('notifications.preferences');
            Route::post('/notifications/preferences', 'NotificationCenterController@savePreferences')->name('notifications.preferences.save');
        });

        // ============================== Feature 9 — استيراد/تصدير معزز ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Admin', 'prefix' => 'data'], function () {
            Route::get('/import', 'ImportExportController@importForm')->name('import.form');
            Route::get('/import/template/{entity}', 'ImportExportController@template')->name('import.template');
            Route::post('/import/upload', 'ImportExportController@upload')->name('import.upload');
            Route::post('/import/{logId}/rollback', 'ImportExportController@rollback')->name('import.rollback');
            Route::get('/export', 'ImportExportController@exportForm')->name('export.form');
            Route::post('/export', 'ImportExportController@export')->name('export.run');
            Route::get('/export/download/{id}', 'ImportExportController@downloadExport')->name('export.download');
        });

        // ============================== Feature 10 — الترقية التلقائية ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Admin', 'prefix' => 'promotion'], function () {
            Route::get('/wizard', 'PromotionWizardController@step1')->name('promotion.wizard');
            Route::post('/preview', 'PromotionWizardController@preview')->name('promotion.preview');
            Route::post('/execute', 'PromotionWizardController@execute')->name('promotion.execute');
        });

        // ============================== Feature 11 — الأتمتة (Scheduler) ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Admin', 'prefix' => 'scheduler'], function () {
            Route::get('/', 'ScheduledTaskController@index')->name('scheduler.index');
            Route::post('/{id}/toggle', 'ScheduledTaskController@toggle')->name('scheduler.toggle');
            Route::post('/run/{name}', 'ScheduledTaskController@runNow')->where('name', '[a-z.]+')->name('scheduler.run');
        });

        // ============================== Feature 12 — النظام والصيانة ==============================
        Route::group(['namespace' => 'App\Http\Controllers\Admin', 'prefix' => 'system'], function () {
            Route::get('/', 'SystemController@index')->name('system.index');
            Route::get('/health', 'SystemController@healthCheck')->name('system.health');
            Route::post('/maintenance', 'SystemController@toggleMaintenance')->name('system.maintenance');
            Route::post('/backup', 'SystemController@backupNow')->name('system.backup');
        });

    }
);
