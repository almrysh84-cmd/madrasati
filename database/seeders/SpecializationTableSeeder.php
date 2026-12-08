<?php

namespace Database\Seeders;

use App\Models\Specialization;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpecializationTableSeeder extends Seeder
{
    /**
     * يملأ جدول التخصصات بكل المواد الدراسية (متوافق مع مواصفات المنهج).
     * يستخدم firstOrCreate حسب الاسم العربي كي لا يكسر مراجع المعلمين الحاليين
     * عند إعادة التشغيل (لا حذف).
     *
     * @return void
     */
    public function run()
    {
        // المواد الفعّالة (13) + غير المفعّلة (4) = 17 تخصصاً متاحاً.
        $specializations = [
            // المواد الأساسية
            ['en' => 'Holy Quran',         'ar' => 'القرآن الكريم'],
            ['en' => 'Islamic Education',  'ar' => 'التربية الإسلامية'],
            ['en' => 'Arabic Language',    'ar' => 'اللغة العربية'],
            ['en' => 'English Language',   'ar' => 'اللغة الإنجليزية'],
            ['en' => 'Mathematics',        'ar' => 'الرياضيات'],
            ['en' => 'Science',            'ar' => 'العلوم'],
            ['en' => 'Social Studies',     'ar' => 'الاجتماعيات'],
            ['en' => 'Physics',            'ar' => 'الفيزياء'],
            ['en' => 'Chemistry',          'ar' => 'الكيمياء'],
            ['en' => 'Biology',            'ar' => 'الأحياء'],
            ['en' => 'Geography',          'ar' => 'الجغرافيا'],
            ['en' => 'History',            'ar' => 'التاريخ'],
            ['en' => 'Civil Society',      'ar' => 'المجتمع المدني'],
            // مواد إضافية (غير مفعّلة افتراضياً في المنهج لكنها تخصصات متاحة)
            ['en' => 'Computer Science',   'ar' => 'الحاسوب'],
            ['en' => 'Art Education',      'ar' => 'التربية الفنية'],
            ['en' => 'Physical Education', 'ar' => 'التربية البدنية'],
            ['en' => 'Behavior',           'ar' => 'السلوك'],
        ];
        foreach ($specializations as $S) {
            // فحص يدوي (العمود Name هو string يحوي JSON، لا يدعم ->> في PG).
            $exists = Specialization::all()->first(function ($sp) use ($S) {
                try { return $sp->getTranslation('Name', 'ar') === $S['ar']; } catch (\Throwable $e) { return false; }
            });
            if (!$exists) {
                Specialization::create(['Name' => $S]);
            }
        }
    }
}
