<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Services\PromotionService;
use Tests\TestCase;

/**
 * Feature 10 — اختبارات الترقية التلقائية (معاينة + قرار نجاح/رسوب + تخرّج).
 */
class PromotionTest extends TestCase
{
    public function test_pass_mark_is_50(): void
    {
        $this->assertSame(50, PromotionService::PASS_MARK);
    }

    public function test_preview_assigns_decision_by_gpa(): void
    {
        $grade = Grade::firstOrCreate(['Name' => 'مرحلة ف'], ['Name_en' => 'G']);
        $pass = Student::create(['name'=>'ناجح','email'=>'pr_'.uniqid().'@madrasati.app','password'=>bcrypt('x'),'Grade_id'=>$grade->id,'Classroom_id'=>1,'section_id'=>1,'gender_id'=>1,'nationalitie_id'=>1,'blood_id'=>1,'Date_Birth'=>'2010-01-01','academic_year'=>'2024/2025']);
        $fail = Student::create(['name'=>'راسب','email'=>'fl_'.uniqid().'@madrasati.app','password'=>bcrypt('x'),'Grade_id'=>$grade->id,'Classroom_id'=>1,'section_id'=>1,'gender_id'=>1,'nationalitie_id'=>1,'blood_id'=>1,'Date_Birth'=>'2010-01-01','academic_year'=>'2024/2025']);
        StudentGrade::create(['student_id'=>$pass->id,'subject_id'=>1,'score'=>80,'date'=>now()->toDateString(),'term'=>'first']);
        StudentGrade::create(['student_id'=>$fail->id,'subject_id'=>1,'score'=>40,'date'=>now()->toDateString(),'term'=>'first']);

        $svc = app(PromotionService::class);
        $preview = $svc->preview($grade->id);
        $dPass = collect($preview)->firstWhere('student_id', $pass->id);
        $dFail = collect($preview)->firstWhere('student_id', $fail->id);
        $this->assertSame('promote', $dPass['decision']);
        $this->assertSame('repeat', $dFail['decision']);
    }

    public function test_academic_year_mark_current(): void
    {
        $y = AcademicYear::firstOrCreate(['name' => '2030/2031'], ['start_date' => '2030-09-01', 'end_date' => '2031-06-30', 'is_current' => false]);
        $y->markCurrent();
        $this->assertTrue((bool) $y->fresh()->is_current);
    }
}
