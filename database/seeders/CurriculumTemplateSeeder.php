<?php

namespace Database\Seeders;

use App\Services\Curriculum\CurriculumTemplateDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Feature 14 — قالب المنهج المركزي (curriculum_templates + curriculum_template_items).
 * يعرّف أي المواد مفعّلة افتراضياً لأي صف/نطاق. Idempotent: إدراج/تحديث القالب
 * مرة واحدة، ثم حذف بنوده وإدراجها مجمّعاً (3 استعلامات فقط بدل ~210).
 *
 * ترتيب الاستدعاء: StagesSeeder → GradesSeeder → SubjectsSeeder → هذا.
 */
class CurriculumTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $tpl = DB::table('curriculum_templates')->where('is_default', true)->first();
        if ($tpl) {
            DB::table('curriculum_templates')->where('id', $tpl->id)->update([
                'name' => 'القالب المنهجي الافتراضي', 'version' => '1.0', 'updated_at' => now(),
            ]);
        } else {
            $tplId = DB::table('curriculum_templates')->insertGetId([
                'name' => 'القالب المنهجي الافتراضي', 'version' => '1.0', 'is_default' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $tpl = (object) ['id' => $tplId];
        }

        DB::table('curriculum_template_items')->where('template_id', $tpl->id)->delete();
        $rows = array_map(fn($item) => [
            'template_id'       => $tpl->id,
            'stage_code'        => $item['stage_code'],
            'grade_code'        => $item['grade_code'],
            'band'              => $item['band'],
            'subject_code'      => $item['subject_code'],
            'is_active_default' => $item['is_active_default'],
            'created_at'        => now(),
            'updated_at'        => now(),
        ], CurriculumTemplateDefinition::templateItems());
        if ($rows) {
            DB::table('curriculum_template_items')->insert($rows);
        }
    }
}
