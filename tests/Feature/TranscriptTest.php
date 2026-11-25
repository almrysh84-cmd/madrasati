<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\StudentGrade;
use App\Services\TranscriptService;
use Tests\TestCase;

/**
 * Feature 6 — اختبارات Transcript (GPA يمني + ترتيب + PDF بـ hash).
 */
class TranscriptTest extends TestCase
{
    private function makeStudentInSection(int $sectionId): Student
    {
        return Student::create([
            'name' => 'طالب ش', 'email' => 'tr_' . uniqid() . '@madrasati.app',
            'password' => bcrypt('x'), 'Grade_id' => 1, 'Classroom_id' => 1, 'section_id' => $sectionId,
            'gender_id' => 1, 'nationalitie_id' => 1, 'blood_id' => 1,
            'Date_Birth' => '2010-01-01', 'academic_year' => '2024/2025',
        ]);
    }

    public function test_grade_text_yemeni_scale(): void
    {
        $this->assertSame('ممتاز', TranscriptService::gradeText(95));
        $this->assertSame('جيد جداً', TranscriptService::gradeText(85));
        $this->assertSame('جيد', TranscriptService::gradeText(75));
        $this->assertSame('ضعيف', TranscriptService::gradeText(40));
    }

    public function test_gpa_is_average_of_grades(): void
    {
        $s = $this->makeStudentInSection(1);
        StudentGrade::create(['student_id'=>$s->id,'subject_id'=>1,'score'=>80,'date'=>now()->toDateString(),'term'=>'first']);
        StudentGrade::create(['student_id'=>$s->id,'subject_id'=>2,'score'=>90,'date'=>now()->toDateString(),'term'=>'first']);
        $svc = app(TranscriptService::class);
        $this->assertSame(85.0, $svc->gpa($s->id));
    }

    public function test_rank_in_section_orders_by_gpa(): void
    {
        $a = $this->makeStudentInSection(2);
        $b = $this->makeStudentInSection(2);
        StudentGrade::create(['student_id'=>$a->id,'subject_id'=>1,'score'=>70,'date'=>now()->toDateString(),'term'=>'first']);
        StudentGrade::create(['student_id'=>$b->id,'subject_id'=>1,'score'=>90,'date'=>now()->toDateString(),'term'=>'first']);
        $svc = app(TranscriptService::class);
        $rankB = $svc->rankInSection($b->id);
        $rankA = $svc->rankInSection($a->id);
        $this->assertSame(1, $rankB['rank'], 'higher GPA = rank 1');
        $this->assertSame(2, $rankA['rank']);
        $this->assertSame(2, $rankB['total_students']);
    }
}
