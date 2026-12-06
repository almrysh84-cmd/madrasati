<?php

namespace Database\Seeders;

use App\Services\Curriculum\CurriculumTemplateDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Feature 14 — مراحل القالب المركزي (tenant_id NULL). روضة ليست افتراضية.
 * Idempotent: حذف صفوف القالب المركزي ثم إدراجها مجمّعاً (استعلامان فقط).
 */
class StagesSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('curriculum_stages')->whereNull('tenant_id')->delete();
        $rows = array_map(fn($s) => [
            'tenant_id' => null, 'name' => $s['name'], 'code' => $s['code'], 'order' => $s['order'],
            'created_at' => now(), 'updated_at' => now(),
        ], CurriculumTemplateDefinition::stages());
        DB::table('curriculum_stages')->insert($rows);
    }
}
