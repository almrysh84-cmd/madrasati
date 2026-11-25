<?php

namespace Database\Seeders;

use App\Models\ViolationType;
use Illuminate\Database\Seeder;

/**
 * Feature 2 — أنواع المخالفات الافتراضية (عربية، بيئة مدرسية يمنية).
 */
class ViolationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name_ar' => 'التأخر الصباحي',         'severity' => 'low',    'default_points' => 1, 'default_action_ar' => 'تنبيه شفوي'],
            ['name_ar' => 'عدم ارتداء الزي المدرسي',  'severity' => 'low',    'default_points' => 2, 'default_action_ar' => 'إخطار ولي الأمر'],
            ['name_ar' => 'إهمال الواجبات',          'severity' => 'medium', 'default_points' => 3, 'default_action_ar' => 'حرمان من الفسحة'],
            ['name_ar' => 'العراك مع الزملاء',        'severity' => 'medium', 'default_points' => 4, 'default_action_ar' => 'إحالة للمرشد'],
            ['name_ar' => 'استخدام الهاتف أثناء الحصة', 'severity' => 'medium', 'default_points' => 3, 'default_action_ar' => 'مصادرة مؤقتة'],
            ['name_ar' => 'الاعتداء على زميل',        'severity' => 'high',   'default_points' => 8, 'default_action_ar' => 'إيقاف يومين + إخطار ولي الأمر'],
            ['name_ar' => 'إهانة معلم',              'severity' => 'high',   'default_points' => 10,'default_action_ar' => 'إيقاف + لجنة انضباط'],
            ['name_ar' => 'الغياب دون عذر',          'severity' => 'medium', 'default_points' => 3, 'default_action_ar' => 'إخطار ولي الأمر'],
        ];
        foreach ($types as $t) {
            ViolationType::firstOrCreate(['name_ar' => $t['name_ar']], $t);
        }
    }
}
