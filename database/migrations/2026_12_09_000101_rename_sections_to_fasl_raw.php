<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * إعادة تسمية الأقسام إلى «الفصل» (نسخة استعلامات خام).
 * النسخة السابقة اعتمدت على Section::all() الذي يُفلتر بنطاق BelongsToTenant،
 * فلم تُحدَّث أقسام المستأجرين. هنا نمرّ مباشرة على جدول sections كله.
 *
 *  - أ / A → الفصل الأول / First Class
 *  - ب / B → الفصل الثاني / Second Class
 *  - علمي / أدبي → تُترك كما هي.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('sections')) {
            return;
        }

        $rows = DB::table('sections')->select('id', 'Name_Section')->get();

        foreach ($rows as $row) {
            $raw = $row->Name_Section;
            $decoded = json_decode($raw, true);
            $ar = is_array($decoded) ? ($decoded['ar'] ?? null) : $raw;
            if ($ar === null) {
                continue;
            }
            $norm = $this->normalize((string) $ar);

            $map = [
                'ا'  => ['ar' => 'الفصل الأول',  'en' => 'First Class'],
                'a'  => ['ar' => 'الفصل الأول',  'en' => 'First Class'],
                '1'  => ['ar' => 'الفصل الأول',  'en' => 'First Class'],
                'ب'  => ['ar' => 'الفصل الثاني', 'en' => 'Second Class'],
                'b'  => ['ar' => 'الفصل الثاني', 'en' => 'Second Class'],
                '2'  => ['ar' => 'الفصل الثاني', 'en' => 'Second Class'],
            ];

            if (!isset($map[$norm])) {
                continue; // علمي / أدبي / غيرها
            }

            $new = ['ar' => $map[$norm]['ar'], 'en' => $map[$norm]['en']];
            DB::table('sections')->where('id', $row->id)
                ->update(['Name_Section' => json_encode($new, JSON_UNESCAPED_UNICODE)]);
        }
    }

    private function normalize(string $v): string
    {
        $v = mb_strtolower(trim($v), 'UTF-8');
        $v = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $v);
        return trim($v);
    }

    public function down(): void
    {
        // لا استرجاع.
    }
};
