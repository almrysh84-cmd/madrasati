<?php

namespace App\Services\Curriculum;

/**
 * Feature 14 — تعريف القالب المنهجي المركزي (مصدر الحقيقة).
 *
 * يُستهلك من:
 *  - Seeders: StagesSeeder / GradesSeeder / SubjectsSeeder / CurriculumTemplateSeeder.
 *  - ApplyCurriculumTemplateToSchool: لنسخ القالب إلى مدرسة جديدة/إعادة تطبيق.
 *
 * قواعد (حسب المتطلبات):
 *  - 3 مراحل: ابتدائية (1-6)، إعدادية (7-9)، ثانوية (10-12).
 *  - الروضة: اختيارية، لا تُنشأ افتراضياً.
 *  - المسارات/الشعب/المكونات: لا تُنشأ تلقائياً.
 *  - المواد المفعّلة افتراضياً للصفوف 1-9 (ابتدائي+إعدادي): 7 مواد.
 *  - المواد المفعّلة افتراضياً للثانوية: 11 مادة.
 *  - 4 مواد في السجل لكن معطّلة (is_active=false): تربية فنية/بدنية/حاسوب/سلوك.
 */
final class CurriculumTemplateDefinition
{
    /** المراحل الثلاث (الروضة ليست افتراضية). */
    public static function stages(): array
    {
        return [
            ['code' => 'primary',      'name' => 'ابتدائية', 'order' => 1],
            ['code' => 'preparatory',  'name' => 'إعدادية',  'order' => 2],
            ['code' => 'secondary',    'name' => 'ثانوية',   'order' => 3],
        ];
    }

    /** 12 صفًا افتراضياً موزّعة على المراحل. */
    public static function grades(): array
    {
        return [
            ['code' => 'g1',  'name' => 'الصف الأول',        'stage' => 'primary',     'order' => 1],
            ['code' => 'g2',  'name' => 'الصف الثاني',       'stage' => 'primary',     'order' => 2],
            ['code' => 'g3',  'name' => 'الصف الثالث',       'stage' => 'primary',     'order' => 3],
            ['code' => 'g4',  'name' => 'الصف الرابع',       'stage' => 'primary',     'order' => 4],
            ['code' => 'g5',  'name' => 'الصف الخامس',       'stage' => 'primary',     'order' => 5],
            ['code' => 'g6',  'name' => 'الصف السادس',       'stage' => 'primary',     'order' => 6],
            ['code' => 'g7',  'name' => 'الصف السابع',       'stage' => 'preparatory', 'order' => 7],
            ['code' => 'g8',  'name' => 'الصف الثامن',       'stage' => 'preparatory', 'order' => 8],
            ['code' => 'g9',  'name' => 'الصف التاسع',       'stage' => 'preparatory', 'order' => 9],
            ['code' => 'g10', 'name' => 'الأول الثانوي',     'stage' => 'secondary',   'order' => 10],
            ['code' => 'g11', 'name' => 'الثاني الثانوي',    'stage' => 'secondary',   'order' => 11],
            ['code' => 'g12', 'name' => 'الثالث الثانوي',    'stage' => 'secondary',   'order' => 12],
        ];
    }

    /**
     * دليل المواد الكامل. is_active=true للمعيارية، false للأربع المعطّلة.
     */
    public static function subjects(): array
    {
        return [
            ['code' => 'quran',    'name' => 'القرآن الكريم',     'is_active' => true],
            ['code' => 'islamic',  'name' => 'التربية الإسلامية', 'is_active' => true],
            ['code' => 'arabic',   'name' => 'اللغة العربية',     'is_active' => true],
            ['code' => 'english',  'name' => 'اللغة الإنجليزية',  'is_active' => true],
            ['code' => 'math',     'name' => 'الرياضيات',         'is_active' => true],
            ['code' => 'science',  'name' => 'العلوم',            'is_active' => true],
            ['code' => 'social',   'name' => 'الاجتماعيات',       'is_active' => true],
            ['code' => 'physics',  'name' => 'الفيزياء',          'is_active' => true],
            ['code' => 'chemistry','name' => 'الكيمياء',          'is_active' => true],
            ['code' => 'biology',  'name' => 'الأحياء',           'is_active' => true],
            ['code' => 'geography','name' => 'الجغرافيا',         'is_active' => true],
            ['code' => 'history',  'name' => 'التاريخ',           'is_active' => true],
            ['code' => 'civic',    'name' => 'المجتمع المدني',    'is_active' => true],
            // معطّلة افتراضياً (موجودة في السجل فقط):
            ['code' => 'art',      'name' => 'التربية الفنية',    'is_active' => false],
            ['code' => 'pe',       'name' => 'التربية البدنية',   'is_active' => false],
            ['code' => 'computer', 'name' => 'الحاسوب',           'is_active' => false],
            ['code' => 'behavior', 'name' => 'السلوك',            'is_active' => false],
        ];
    }

    /** المواد المفعّلة افتراضياً لكل نطاق. */
    public static function activeSubjectsByBand(): array
    {
        return [
            // الصفوف 1-9 (ابتدائي + إعدادي): 7 مواد.
            'primary'     => ['quran', 'islamic', 'arabic', 'english', 'math', 'science', 'social'],
            'preparatory' => ['quran', 'islamic', 'arabic', 'english', 'math', 'science', 'social'],
            // الثانوية: 11 مادة.
            'secondary'   => ['quran', 'islamic', 'arabic', 'english', 'math', 'physics', 'chemistry', 'biology', 'geography', 'history', 'civic'],
        ];
    }

    /** الفصلان الافتراضيان. */
    public static function terms(): array
    {
        return [
            ['name' => 'الفصل الأول', 'order' => 1],
            ['name' => 'الفصل الثاني', 'order' => 2],
        ];
    }

    /**
     * بنود القالب: لكل صف، أي المواد (code) مفعّلة افتراضياً.
     * يُستخدم في CurriculumTemplateSeeder ثم في ApplyCurriculumTemplateToSchool.
     */
    public static function templateItems(): array
    {
        $items = [];
        $byBand = self::activeSubjectsByBand();
        foreach (self::grades() as $g) {
            $stage = $g['stage'];
            // النطاق = اسم المرحلة لجدول band.
            foreach ($byBand[$stage] as $subjectCode) {
                $items[] = [
                    'stage_code'         => $stage,
                    'grade_code'         => $g['code'],
                    'band'               => $stage,
                    'subject_code'       => $subjectCode,
                    'is_active_default'  => true,
                ];
            }
        }
        return $items;
    }

    /** اسم العام الدراسي الافتراضي حسب التاريخ الحالي (YYYY/YYYY). */
    public static function defaultAcademicYearName(\DateTimeInterface $at = null): string
    {
        $at ??= now();
        $year = (int) $at->format('Y');
        $month = (int) $at->format('n');
        // العام الدراسي يبدأ عادةً في أيلول/سبتمبر: من أيلول فصاعداً → year/year+1.
        return $month >= 9
            ? sprintf('%d/%d', $year, $year + 1)
            : sprintf('%d/%d', $year - 1, $year);
    }
}
