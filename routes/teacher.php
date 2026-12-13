<?php

use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

/*
|--------------------------------------------------------------------------
| student Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


//==============================Translate all pages============================
Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath', 'auth:teacher']
    ],
    function () {

        //==============================dashboard============================
        Route::get('/teacher/dashboard', function () {
            // نطاق المعلم من الخدمة الموحّدة (صفوف المواد + أقسام teacher_section)
            $scope = app(\App\Services\TeacherScopeService::class);
            $teacherId = auth()->user()->id;
            $data['count_sections'] = count($scope->sectionIds($teacherId));
            $data['count_students'] = $scope->students($teacherId)->count();

            return view('pages.Teachers.dashboard.dashboard', $data);
        })->name('dashboard.teachers');

        // جدول حصص المعلم (حصصه في كل الشعب) — رابط مميز حتى لا يتعارض مع /timetable الإداري
        Route::get('teacher/timetable', function () {
            return view('pages.Teachers.dashboard.Timetable.index');
        })->name('teacher.timetable.grid');

        Route::group(['namespace' => 'App\Http\Controllers\Teachers\dashboard'], function () {
            //==============================students============================
            Route::get('student', 'StudentController@index')->name('student.index');
            Route::get('sections', 'StudentController@sections')->name('sections');
            Route::post('attendance', 'StudentController@attendance')->name('attendance');

            Route::get('attendance_report', 'StudentController@attendanceReport')->name('attendance.report');
            Route::post('attendance_report', 'StudentController@attendanceSearch')->name('attendance.search');
            Route::resource('quizzes', 'QuizzController');
            Route::resource('questions', 'QuestionController')->except(['index', 'create']);

            // ==================== استيراد أسئلة الاختبار من Excel ====================
            Route::get('questions-import/template', 'QuestionController@downloadTemplate')->name('questions.import.template');
            Route::get('questions-import/{quizze}/form', 'QuestionController@showImportForm')->name('questions.import.form');
            Route::post('questions-import/{quizze}', 'QuestionController@import')->name('questions.import.store');
            Route::resource('online_zoom_classes', 'OnlineZoomClassesController')->except(['show', 'edit', 'update']);

            Route::get('/indirect', 'OnlineZoomClassesController@indirectCreate')->name('indirect.teacher.create');
            Route::post('/indirect', 'OnlineZoomClassesController@storeIndirect')->name('indirect.teacher.store');

            Route::get('profile', 'ProfileController@index')->name('profile.show');
            Route::post('profile/{id}', 'ProfileController@update')->name('profile.update');

            Route::get('student_quizze/{id}', 'QuizzController@student_quizze')->name('student.quizze');
            Route::post('repeat_quizze', 'QuizzController@repeat_quizze')->name('repeat.quizze');

            // ==================== الواجبات (Homework) ====================
            Route::resource('homework', 'HomeworkController');
            Route::post('homework_question', 'HomeworkController@storeQuestion')->name('homework.question.store');
            Route::get('homework_question/{id}', 'HomeworkController@destroyQuestion')->name('homework.question.destroy');
            Route::get('homework/{id}/submissions', 'HomeworkController@submissions')->name('homework.submissions');
            Route::post('homework_submission/{id}/grade', 'HomeworkController@gradeSubmission')->name('homework.submission.grade');
            Route::get('homework_submission/{id}/download', 'HomeworkController@downloadSubmission')->name('homework.submission.download');
            Route::get('homework_download/{filename}', 'HomeworkController@download')->name('homework.download');

            // ==================== التقديرات (Student Grades) ====================
            Route::get('grades', 'GradeController@index')->name('grades.index');
            Route::post('grades', 'GradeController@store')->name('grades.store');
            Route::get('grades_report', 'GradeController@report')->name('grades.report');
            Route::post('grades_report', 'GradeController@search')->name('grades.search');
            Route::get('get_students', 'GradeController@getStudents')->name('grades.getStudents');

            // ==================== بنك الأسئلة المركزي (Question Bank) ====================
            Route::resource('question_bank', 'QuestionBankController');
            Route::get('question_bank_export', 'QuestionBankController@export')->name('question_bank.export');
            Route::post('question_bank_import', 'QuestionBankController@import')->name('question_bank.import');
            Route::get('question_bank_search', 'QuestionBankController@search')->name('question_bank.search');

            // ==================== إعلانات المعلم للطلاب ====================
            Route::get('my_announcements', 'TeacherAnnouncementController@index')->name('teacher.announcements.index');
            Route::get('my_announcements/create', 'TeacherAnnouncementController@create')->name('teacher.announcements.create');
            Route::post('my_announcements', 'TeacherAnnouncementController@store')->name('teacher.announcements.store');
            Route::delete('my_announcements/{id}', 'TeacherAnnouncementController@destroy')->name('teacher.announcements.destroy');

            // ==================== الرسائل (Messaging with parents) ====================
            // ملاحظة: استخدمنا 'teacher_messages' بدلاً من 'messages' لتجنب التعارض
            // مع Route::resource('homework', ...) وroutes أخرى في parent.php
            Route::get('teacher_messages', [\App\Http\Controllers\Teachers\dashboard\TeacherMessagesController::class, 'index'])->name('teacher.messages.index');
            Route::get('teacher_messages/{parentId}', [\App\Http\Controllers\Teachers\dashboard\TeacherMessagesController::class, 'show'])->name('teacher.messages.show');
            Route::post('teacher_messages/{parentId}', [\App\Http\Controllers\Teachers\dashboard\TeacherMessagesController::class, 'store'])->name('teacher.messages.store');

            // ==================== الرسائل مع الطلاب (student ↔ teacher) ====================
            Route::get('student_messages', [\App\Http\Controllers\Teachers\dashboard\TeacherMessagesController::class, 'studentIndex'])->name('teacher.student_messages.index');
            Route::get('student_messages/{studentId}', [\App\Http\Controllers\Teachers\dashboard\TeacherMessagesController::class, 'studentShow'])->name('teacher.student_messages.show');
            Route::post('student_messages/{studentId}', [\App\Http\Controllers\Teachers\dashboard\TeacherMessagesController::class, 'studentStore'])->name('teacher.student_messages.store');

            // ==================== Quiz Builder المتقدم ====================
            Route::get('quiz_builder/{quizId}', function ($quizId) {
                $quiz = \App\Models\Quizze::findOrFail($quizId);
                // تحقق الملكية
                if ($quiz->teacher_id !== auth()->user()->id) {
                    abort(403, 'غير مصرح');
                }
                return view('pages.Teachers.dashboard.quiz_builder_page', compact('quiz'));
            })->name('teacher.quiz.builder');

            // ==================== مراقبة المحاولات + النتائج والتحليلات ====================
            $qz = \App\Http\Controllers\Teachers\dashboard\QuizzController::class;
            Route::get('quizzes/{id}/attempts', [$qz, 'attempts'])->name('teacher.quiz.attempts');
            Route::get('quiz_attempts/{attemptId}', [$qz, 'attemptShow'])->name('teacher.quiz.attempt.show');
            Route::post('quiz_attempts/{attemptId}/extend', [$qz, 'attemptExtend'])->name('teacher.quiz.attempt.extend');
            Route::post('quiz_attempts/{attemptId}/terminate', [$qz, 'attemptTerminate'])->name('teacher.quiz.attempt.terminate');
            Route::get('quizzes/{id}/export-results', [$qz, 'exportResults'])->name('teacher.quiz.export');
            Route::get('quizzes/{id}/analytics', [$qz, 'analytics'])->name('teacher.quiz.analytics');
        });

        // ==================== لوحة الإعلانات (Announcements Board) ====================
        Route::get('/teacher/announcements', function () {
            $announcements = \App\Models\Announcement::with('creator')
                ->published()
                ->forAudience('teachers')
                ->orderBy('created_at', 'desc')
                ->get();
            return view('pages.Announcements.role_view', compact('announcements'));
        })->name('teacher.announcements');

        // ==================== الإشعارات (Notifications) ====================
        Route::get('/teacher/notifications', 'App\Http\Controllers\Notification\NotificationController@index')->name('teacher.notifications.index');
        Route::post('/teacher/notifications/{id}/mark-as-read', 'App\Http\Controllers\Notification\NotificationController@markAsRead')->name('teacher.notifications.markAsRead');
        Route::post('/teacher/notifications/mark-all-as-read', 'App\Http\Controllers\Notification\NotificationController@markAllAsRead')->name('teacher.notifications.markAllAsRead');
        Route::get('/teacher/notifications/unread-count', 'App\Http\Controllers\Notification\NotificationController@unreadCount')->name('teacher.notifications.unreadCount');
    }
);
