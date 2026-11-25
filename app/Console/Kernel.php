<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();

        // ===== النسخ الاحتياطي - spatie/laravel-backup =====
        // نسخة احتياطية يومية لقاعدة البيانات عند الساعة 2:00 صباحاً
        $schedule->command('backup:run --only-db')
            ->dailyAt('02:00')
            ->onSuccess(function () {
                \Log::info('تم إنشاء النسخة الاحتياطية اليومية بنجاح');
            })
            ->onFailure(function () {
                \Log::error('فشل إنشاء النسخة الاحتياطية اليومية');
            });

        // تنظيف النسخ الاحتياطية القديمة أسبوعياً يوم الأحد الساعة 3:00 صباحاً
        $schedule->command('backup:clean')
            ->weekly()
            ->sundays()
            ->at('03:00');

        // مراقبة صحة النسخ الاحتياطية يومياً الساعة 6:00 صباحاً
        $schedule->command('backup:monitor')
            ->dailyAt('06:00');

        // ===== Feature 11 — المهام المجدولة المركزية =====
        // تشغيل يومي (رسوم شهرية + غياب متكرر) الساعة 8:00 + 9:00
        $schedule->command('app:run-scheduled --task=fees.daily')->dailyAt('08:00')->withoutOverlapping();
        $schedule->command('app:run-scheduled --task=absence.daily')->dailyAt('09:00')->withoutOverlapping();
        // تقرير أسبوعي للمدير يوم السبت 10:00
        $schedule->command('app:run-scheduled --task=report.weekly')->weeklyOn(6, '10:00');
        // نسخ احتياطي شهري + تنبيه جاهزية الترقية
        $schedule->command('app:run-scheduled --task=backup.monthly')->monthlyOn(1, '02:00');
        $schedule->command('app:run-scheduled --task=promotion.readiness')->cron('0 9 1 5 *');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
