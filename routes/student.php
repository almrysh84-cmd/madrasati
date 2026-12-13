<?php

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
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath', 'auth:student']
    ],
    function () {

        //==============================dashboard============================
        Route::get('/student/dashboard', function () {
            return view('pages.Students.dashboard');
        })->name('dashboard.Students');

        // جدول حصص الطالب الأسبوعي
        Route::get('/student/timetable', function () {
            return view('pages.Students.timetable');
        })->name('student.timetable');

        Route::group(['namespace' => 'App\Http\Controllers\Students\dashboard'], function () {
            Route::resource('student_exams', 'ExamsController');
            Route::resource('profile-student', 'ProfileController');

            // ==================== واجبات الطالب (Student Homework) ====================
            Route::get('my_homework', [\App\Http\Controllers\Students\dashboard\StudentHomeworkController::class, 'index'])->name('student.homework.index');
            Route::get('my_homework/{id}', [\App\Http\Controllers\Students\dashboard\StudentHomeworkController::class, 'show'])->name('student.homework.show');
            Route::post('my_homework/{id}/submit', [\App\Http\Controllers\Students\dashboard\StudentHomeworkController::class, 'submit'])->name('student.homework.submit');
            Route::get('student_homework_download/{filename}', [\App\Http\Controllers\Students\dashboard\StudentHomeworkController::class, 'download'])->name('student.homework.download');

            // ==================== المواد الدراسية (Student Subjects) ====================
            Route::get('student_subjects', [\App\Http\Controllers\Students\dashboard\StudentSubjectsController::class, 'index'])->name('student.subjects.index');
            Route::get('student_subjects/{subjectId}', [\App\Http\Controllers\Students\dashboard\StudentSubjectsController::class, 'show'])->name('student.subjects.show');
            Route::get('student_subjects/{subjectId}/messages', [\App\Http\Controllers\Students\dashboard\StudentSubjectsController::class, 'messages'])->name('student.subjects.messages');
            Route::post('student_subjects/{subjectId}/messages', [\App\Http\Controllers\Students\dashboard\StudentSubjectsController::class, 'sendMessage'])->name('student.subjects.sendMessage');

            // ==================== أداء الاختبار المتقدم (Quiz Taker) ====================
            // (كان مكون Livewire quiz-taker مفقوداً → 500؛ الآن controller كامل
            //  يتحقق من صف/فصل/قسم الطالب ويصحح الأسئلة الموضوعية آلياً)
            Route::get('take_quiz/{quizId}', [\App\Http\Controllers\Students\dashboard\QuizTakerController::class, 'show'])->name('student.take_quiz');
            Route::post('take_quiz/{quizId}/start', [\App\Http\Controllers\Students\dashboard\QuizTakerController::class, 'start'])->name('student.take_quiz.start');
            Route::post('take_quiz/{quizId}/submit', [\App\Http\Controllers\Students\dashboard\QuizTakerController::class, 'submit'])->name('student.take_quiz.submit');

            // ==================== المحاولات: نبض + أحداث النزاهة + سجل الطالب ====================
            Route::post('attempts/{attemptId}/heartbeat', [\App\Http\Controllers\Students\dashboard\QuizTakerController::class, 'heartbeat'])->name('student.attempt.heartbeat');
            Route::post('attempts/{attemptId}/event', [\App\Http\Controllers\Students\dashboard\QuizTakerController::class, 'event'])->name('student.attempt.event');
            // ==================== DIAG (مؤقت — يُحذف) ====================
            Route::get('quiz_diag', function () {
                $out = [];
                $s = auth()->user();
                $out[] = 'user=' . $s->id . ' grade=' . $s->Grade_id . ' class=' . $s->Classroom_id;
                try {
                    $quiz = \App\Models\Quizze::findOrFail(55);
                    $out[] = 'quiz ok id=' . $quiz->id . ' timer_type=' . $quiz->timer_type
                        . ' qts=' . $quiz->question_time_seconds . ' dur=' . $quiz->duration_minutes
                        . ' questions=' . $quiz->questions->count();
                } catch (\Throwable $e) {
                    $out[] = 'QUIZ ERR: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
                }
                try {
                    $att = \App\Models\ExamAttempt::where('quizze_id', 55)->where('student_id', $s->id)->first();
                    $out[] = 'attempt=' . ($att ? $att->id : 'none');
                } catch (\Throwable $e) {
                    $out[] = 'ATT ERR: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
                }
                try {
                    $html = view('pages.Students.dashboard.quiz_taker_page', [
                        'mode' => 'intro',
                        'quiz' => \App\Models\Quizze::findOrFail(55),
                        'degree' => null,
                        'used' => 0,
                        'attemptsLeft' => null,
                        'questionsCount' => 30,
                    ])->render();
                    $out[] = 'VIEW OK len=' . strlen($html);
                } catch (\Throwable $e) {
                    $out[] = 'VIEW ERR: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
                }
                return implode('<br>', $out);
            });


            Route::get('my_attempts', [\App\Http\Controllers\Students\dashboard\QuizTakerController::class, 'myAttempts'])->name('student.attempts.history');

            // ==================== صفحات إثرائية (درجاتي/إنجازاتي/مساعدة) ====================
            Route::get('student_grades', [\App\Http\Controllers\Students\dashboard\StudentDashboardController::class, 'grades'])->name('student.grades');
            Route::get('student_achievements', [\App\Http\Controllers\Students\dashboard\StudentDashboardController::class, 'achievements'])->name('student.achievements');
            Route::get('student_help', [\App\Http\Controllers\Students\dashboard\StudentDashboardController::class, 'help'])->name('student.help');
            Route::get('student_library_download/{filename}', [\App\Http\Controllers\Students\dashboard\StudentDashboardController::class, 'libraryDownload'])->name('student.library.download');
        });

        // ==================== لوحة الإعلانات (Announcements Board) ====================
        Route::get('/student/announcements', function () {
            $announcements = \App\Models\Announcement::with('creator')
                ->published()
                ->forAudience('students')
                ->orderBy('created_at', 'desc')
                ->get();
            return view('pages.Announcements.role_view', compact('announcements'));
        })->name('student.announcements');

        // ==================== الإشعارات (Notifications) ====================
        // مسارات الإشعارات للطالب — تسمح للطالب برؤية إشعاراته وتمييزها كمقروءة
        Route::get('/student/notifications', 'App\Http\Controllers\Notification\NotificationController@index')->name('student.notifications.index');
        Route::post('/student/notifications/{id}/mark-as-read', 'App\Http\Controllers\Notification\NotificationController@markAsRead')->name('student.notifications.markAsRead');
        Route::post('/student/notifications/mark-all-as-read', 'App\Http\Controllers\Notification\NotificationController@markAllAsRead')->name('student.notifications.markAllAsRead');
        Route::get('/student/notifications/unread-count', 'App\Http\Controllers\Notification\NotificationController@unreadCount')->name('student.notifications.unreadCount');
    }
);
