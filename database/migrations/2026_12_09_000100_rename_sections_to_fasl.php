<?php

use App\Models\Section;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * إعادة تسمية الأقسام إلى «الفصل»: كل صف يتكون من فصلين (الأول/الثاني).
 *  - أ / A / 1 → «الفصل الأول» / «First Class»
 *  - ب / B / 2 → «الفصل الثاني» / «Second Class»
 *  - علمي / أدبي (مسارات الثانوي) تُترك دون تغيير.
 *
 * نمرّ عبر نموذج Section (spatie translatable) ليُكتب JSON صحيح أيّاً كان
 * تنسيق التخزين السابق (نصّ صافٍ أو {ar,en}).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('sections')) {
            return;
        }

        foreach (Section::all() as $section) {
            $ar = trim((string) $section->getTranslation('Name_Section', 'ar'));
            $norm = $this->normalize($ar);

            $map = [
                'ا'  => ['ar' => 'الفصل الأول',  'en' => 'First Class'],
                'a'  => ['ar' => 'الفصل الأول',  'en' => 'First Class'],
                '1'  => ['ar' => 'الفصل الأول',  'en' => 'First Class'],
                'ب'  => ['ar' => 'الفصل الثاني', 'en' => 'Second Class'],
                'b'  => ['ar' => 'الفصل الثاني', 'en' => 'Second Class'],
                '2'  => ['ar' => 'الفصل الثاني', 'en' => 'Second Class'],
            ];

            if (isset($map[$norm])) {
                $section->setTranslation('Name_Section', 'ar', $map[$norm]['ar']);
                $section->setTranslation('Name_Section', 'en', $map[$norm]['en']);
                $section->save();
            }
            // علمي/أدبي/غيرها → تُترك كما هي.
        }
    }

    private function normalize(string $v): string
    {
        $v = mb_strtolower($v, 'UTF-8');
        // توحيد أشكال الألف
        $v = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $v);
        return trim($v);
    }

    public function down(): void
    {
        // لا نُعيد التسمية القديمة حفاظاً على أي مرجعية جديدة.
    }
};
