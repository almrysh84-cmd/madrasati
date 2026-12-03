<?php

namespace Database\Seeders;

use App\Models\Period;
use Illuminate\Database\Seeder;

/**
 * Feature 3 — فترات الحصص الافتراضية (يوم دراسي يمني).
 */
class PeriodSeeder extends Seeder
{
    public function run(): void
    {
        $periods = [
            ['number'=>1,'name_ar'=>'الحصة الأولى','start_time'=>'07:30','end_time'=>'08:10','is_break'=>false],
            ['number'=>2,'name_ar'=>'الحصة الثانية','start_time'=>'08:10','end_time'=>'08:50','is_break'=>false],
            ['number'=>3,'name_ar'=>'الحصة الثالثة','start_time'=>'08:50','end_time'=>'09:30','is_break'=>false],
            ['number'=>4,'name_ar'=>'الاستراحة الأولى','start_time'=>'09:30','end_time'=>'09:45','is_break'=>true],
            ['number'=>5,'name_ar'=>'الحصة الرابعة','start_time'=>'09:45','end_time'=>'10:25','is_break'=>false],
            ['number'=>6,'name_ar'=>'الحصة الخامسة','start_time'=>'10:25','end_time'=>'11:05','is_break'=>false],
            ['number'=>7,'name_ar'=>'الحصة السادسة','start_time'=>'11:05','end_time'=>'11:45','is_break'=>false],
        ];
        foreach ($periods as $p) {
            Period::firstOrCreate(['number' => $p['number']], $p);
        }
    }
}
