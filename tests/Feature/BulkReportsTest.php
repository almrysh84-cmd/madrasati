<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Services\BulkReportService;
use Tests\TestCase;

/**
 * Feature 7 — اختبارات التقارير الجماعية (اختيار الطلاب + أنواع التقارير).
 */
class BulkReportsTest extends TestCase
{
    public function test_supported_types(): void
    {
        $this->assertSame(['transcript', 'attendance', 'grades_sheet'], BulkReportService::TYPES);
    }

    public function test_students_for_section(): void
    {
        $s1 = Student::create(['name'=>'ر1','email'=>'br1_'.uniqid().'@madrasati.app','password'=>bcrypt('x'),'Grade_id'=>1,'Classroom_id'=>1,'section_id'=>7,'gender_id'=>1,'nationalitie_id'=>1,'blood_id'=>1,'Date_Birth'=>'2010-01-01','academic_year'=>'2024/2025']);
        $s2 = Student::create(['name'=>'ر2','email'=>'br2_'.uniqid().'@madrasati.app','password'=>bcrypt('x'),'Grade_id'=>1,'Classroom_id'=>1,'section_id'=>7,'gender_id'=>1,'nationalitie_id'=>1,'blood_id'=>1,'Date_Birth'=>'2010-01-01','academic_year'=>'2024/2025']);
        $svc = app(BulkReportService::class);
        $ids = $svc->studentsForSection(7);
        $this->assertCount(2, $ids);
        $this->assertContains($s1->id, $ids->all());
        $this->assertContains($s2->id, $ids->all());
    }
}
