<?php

namespace Database\Seeders;

use App\Services\Curriculum\CurriculumTemplateDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Feature 14 — دليل المواد المركزي (tenant_id NULL).
 * 13 مادة معيارية is_active=true، و4 معطّلة (فنية/بدنية/حاسوب/سلوك).
 * Idempotent: حذف ثم إدراج مجمّع.
 */
class SubjectsSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('curriculum_subjects')->whereNull('tenant_id')->delete();
        $rows = array_map(fn($s) => [
            'tenant_id' => null, 'name' => $s['name'], 'code' => $s['code'], 'is_active' => $s['is_active'],
            'created_at' => now(), 'updated_at' => now(),
        ], CurriculumTemplateDefinition::subjects());
        DB::table('curriculum_subjects')->insert($rows);
    }
}
