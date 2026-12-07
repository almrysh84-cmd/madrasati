<?php

namespace Database\Seeders;

use App\Services\Curriculum\CurriculumTemplateDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Feature 14 — صفوف القالب المركزي (12 صفًا، tenant_id NULL)، مربوطة بمراحل القالب.
 * Idempotent: حذف ثم إدراج مجمّع (استعلامان + قراءة واحدة للمراحل).
 */
class GradesSeeder extends Seeder
{
    public function run(): void
    {
        $stageByCode = DB::table('curriculum_stages')->whereNull('tenant_id')->pluck('id', 'code');

        $rows = [];
        foreach (CurriculumTemplateDefinition::grades() as $g) {
            $stageId = $stageByCode[$g['stage']] ?? null;
            if ($stageId === null) {
                continue;
            }
            $rows[] = [
                'tenant_id' => null, 'stage_id' => $stageId,
                'name' => $g['name'], 'code' => $g['code'], 'order' => $g['order'],
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        DB::table('curriculum_grades')->whereNull('tenant_id')->delete();
        if ($rows) {
            DB::table('curriculum_grades')->insert($rows);
        }
    }
}
