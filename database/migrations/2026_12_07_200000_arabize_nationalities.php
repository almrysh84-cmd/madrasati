<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Nationalitie;

/**
 * قصر جدول nationalities على الدول العربية (22 دولة) فقط،
 * مع جعل "اليمني" الأساسي/الافتراضي. أي جنسية غير عربية تُحذف،
 * ومراجع الطلاب وأولياء الأمور التي تشير إليها تُعاد توجيهها إلى اليمني
 * كي لا تنكسر القيود الأجنبية.
 *
 * آمن للتشغيل المتكرر (idempotent).
 */
return new class extends Migration {

    /** الدول العربية: ar => en. اليمني أولاً. */
    private array $arab = [
        'يمني'      => 'Yemeni',
        'جزائري'    => 'Algerian',
        'بحريني'    => 'Bahraini',
        'جزر القمر' => 'Comorian',
        'جيبوتي'    => 'Djiboutian',
        'مصري'      => 'Egyptian',
        'إماراتي'   => 'Emirati',
        'عراقي'     => 'Iraqi',
        'أردني'     => 'Jordanian',
        'كويتي'     => 'Kuwaiti',
        'لبناني'    => 'Lebanese',
        'ليبي'      => 'Libyan',
        'موريتاني'  => 'Mauritanian',
        'مغربي'     => 'Moroccan',
        'عماني'     => 'Omani',
        'فلسطيني'   => 'Palestinian',
        'قطري'      => 'Qatari',
        'سعودي'     => 'Saudi',
        'صومالي'    => 'Somali',
        'سوداني'    => 'Sudanese',
        'سوري'      => 'Syrian',
        'تونسي'     => 'Tunisian',
    ];

    public function up(): void
    {
        // 1) أدخل أي دولة عربية مفقودة (لمسار جديد) — firstOrCreate حسب الاسم العربي.
        foreach ($this->arab as $ar => $en) {
            $exists = Nationalitie::all()->first(function ($n) use ($ar) {
                try { return $n->getTranslation('Name', 'ar') === $ar; } catch (\Throwable $e) { return false; }
            });
            if (!$exists) {
                Nationalitie::create(['Name' => ['en' => $en, 'ar' => $ar]]);
            }
        }

        // 2) مجموعة معرّفات الجنسيات العربية (بعد الإدراج).
        $arabIds = Nationalitie::all()
            ->filter(function ($n) {
                try { return in_array($n->getTranslation('Name', 'ar'), array_keys($this->arab)); }
                catch (\Throwable $e) { return false; }
            })
            ->pluck('id')
            ->toArray();

        // 3) معرّف اليمني (الافتراضي) لإعادة التوجيه.
        $yemeni = Nationalitie::all()->first(function ($n) {
            try { return $n->getTranslation('Name', 'ar') === 'يمني'; } catch (\Throwable $e) { return false; }
        });
        $yemeniId = $yemeni?->id ?? (empty($arabIds) ? null : $arabIds[0]);

        if ($yemeniId) {
            // 4) أعد توجيه مراجع الطلاب غير العربية إلى اليمني.
            DB::table('students')
                ->whereNotIn('nationalitie_id', $arabIds)
                ->whereNotNull('nationalitie_id')
                ->update(['nationalitie_id' => $yemeniId]);

            // 5) أعد توجيه مراجع أولياء الأمور (الأب/الأم) غير العربية إلى اليمني.
            if (DB::getSchemaBuilder()->hasTable('my__parents')) {
                DB::table('my__parents')
                    ->whereNotIn('Nationality_Father_id', $arabIds)
                    ->whereNotNull('Nationality_Father_id')
                    ->update(['Nationality_Father_id' => $yemeniId]);
                DB::table('my__parents')
                    ->whereNotIn('Nationality_Mother_id', $arabIds)
                    ->whereNotNull('Nationality_Mother_id')
                    ->update(['Nationality_Mother_id' => $yemeniId]);
            }
        }

        // 6) احذف الجنسيات غير العربية.
        Nationalitie::whereNotIn('id', $arabIds)->delete();
    }

    public function down(): void
    {
        // لا يمكن استعادة الجنسيات المحذوفة بأمان؛ نتركها كما هي.
    }
};
