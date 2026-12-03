<?php

namespace Database\Seeders;

use App\Models\FeeType;
use Illuminate\Database\Seeder;

/**
 * Feature 1 — بيانات أنواع الرسوم الافتراضية (عربية، بيئة يمنية، عملة YER).
 */
class FeeTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name_ar' => 'الرسوم الدراسية السنوية', 'name_en' => 'Annual Tuition', 'code' => 'tuition', 'frequency' => 'yearly',  'amount' => 120000, 'auto_generate' => false],
            ['name_ar' => 'رسوم النقل المدرسي',      'name_en' => 'Bus Fee',         'code' => 'bus',     'frequency' => 'monthly', 'amount' => 8000,   'auto_generate' => true],
            ['name_ar' => 'الزي المدرسي',            'name_en' => 'Uniform',         'code' => 'uniform', 'frequency' => 'one_time','amount' => 15000,  'auto_generate' => false],
            ['name_ar' => 'رسوم الأنشطة',            'name_en' => 'Activities',      'code' => 'activity','frequency' => 'termly',  'amount' => 5000,   'auto_generate' => false],
            ['name_ar' => 'الكتب والقرطاسية',         'name_en' => 'Books',           'code' => 'books',   'frequency' => 'one_time','amount' => 10000,  'auto_generate' => false],
            ['name_ar' => 'المخبرية والحواسيب',       'name_en' => 'Lab Fee',         'code' => 'lab',     'frequency' => 'yearly',  'amount' => 6000,   'auto_generate' => false],
        ];
        foreach ($types as $t) {
            FeeType::firstOrCreate(['code' => $t['code']], $t);
        }
    }
}
