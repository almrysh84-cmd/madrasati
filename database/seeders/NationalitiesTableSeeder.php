<?php

namespace Database\Seeders;

use App\Models\Nationalitie;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NationalitiesTableSeeder extends Seeder
{
    /**
     * جنسيات الدول العربية فقط (22 دولة) — اليمني أولاً باعتباره الافتراضي/الأساسي.
     * أي جنسية خارج هذه القائمة تُحذف، ومراجع الطلاب/أولياء الأمور تُعاد توجيهها
     * إلى اليمني عبر migration منفصل (arabize_nationalities).
     *
     * @return void
     */
    public function run()
    {
        DB::table('nationalities')->delete();

        // اليمني أولاً (الافتراضي)، ثم بقية الدول العربية أبجدياً.
        $nationals = [
            ['en' => 'Yemeni',      'ar' => 'يمني'],
            ['en' => 'Algerian',    'ar' => 'جزائري'],
            ['en' => 'Bahraini',    'ar' => 'بحريني'],
            ['en' => 'Comorian',    'ar' => 'جزر القمر'],
            ['en' => 'Djiboutian',  'ar' => 'جيبوتي'],
            ['en' => 'Egyptian',    'ar' => 'مصري'],
            ['en' => 'Emirati',     'ar' => 'إماراتي'],
            ['en' => 'Iraqi',       'ar' => 'عراقي'],
            ['en' => 'Jordanian',   'ar' => 'أردني'],
            ['en' => 'Kuwaiti',     'ar' => 'كويتي'],
            ['en' => 'Lebanese',    'ar' => 'لبناني'],
            ['en' => 'Libyan',      'ar' => 'ليبي'],
            ['en' => 'Mauritanian', 'ar' => 'موريتاني'],
            ['en' => 'Moroccan',    'ar' => 'مغربي'],
            ['en' => 'Omani',       'ar' => 'عماني'],
            ['en' => 'Palestinian', 'ar' => 'فلسطيني'],
            ['en' => 'Qatari',      'ar' => 'قطري'],
            ['en' => 'Saudi',       'ar' => 'سعودي'],
            ['en' => 'Somali',      'ar' => 'صومالي'],
            ['en' => 'Sudanese',    'ar' => 'سوداني'],
            ['en' => 'Syrian',      'ar' => 'سوري'],
            ['en' => 'Tunisian',    'ar' => 'تونسي'],
        ];

        foreach ($nationals as $n) {
            Nationalitie::create(['Name' => $n]);
        }
    }
}
