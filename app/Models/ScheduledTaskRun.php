<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduledTaskRun extends Model
{
    protected $table = 'scheduled_task_runs';

    protected $fillable = ['name', 'description_ar', 'cron', 'enabled', 'last_run_at', 'last_result', 'last_error', 'last_duration_ms'];

    protected $casts = ['enabled' => 'boolean', 'last_run_at' => 'datetime', 'last_duration_ms' => 'integer'];

    /** تسجيل نتيجة تشغيل مهمة (upsert) */
    public static function recordRun(string $name, string $result, ?string $error = null, int $durationMs = 0): void
    {
        static::updateOrCreate(['name' => $name], [
            'last_run_at' => now(),
            'last_result' => $result,
            'last_error'  => $error,
            'last_duration_ms' => $durationMs,
        ]);
    }

    public static function ensureSeeded(): void
    {
        $defs = [
            ['name' => 'fees.daily', 'description_ar' => 'توليد استحقاقات شهرية + إشعار أولياء الأمور', 'cron' => '0 8 * * *'],
            ['name' => 'absence.daily', 'description_ar' => 'غياب متكرر (≥3 أيام) → إشعار + مخالفة تلقائية', 'cron' => '0 9 * * *'],
            ['name' => 'report.weekly', 'description_ar' => 'تقرير أسبوعي للمدير', 'cron' => '0 10 * * 6'],
            ['name' => 'backup.monthly', 'description_ar' => 'نسخ احتياطي شهري + إشعار', 'cron' => '0 2 1 * *'],
            ['name' => 'promotion.readiness', 'description_ar' => 'تنبيه جاهزية الترقية قبل نهاية العام', 'cron' => '0 9 1 5 *'],
        ];
        foreach ($defs as $d) { static::firstOrCreate(['name' => $d['name']], $d); }
    }
}
