<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * نطاق المعلم الموحّد — المصدر الوحيد لـ"ماذا يرى المعلم من طلاب/صفوف/أقسام".
 *
 * القاعدة (المطلوبة من المستخدم): عند إسناد مادة لمعلم في صف معيّن، يرتبط
 * تلقائياً بطلاب ذلك الصف ويظهرهم لديه — دون الحاجة لربط يدوي لكل قسم عبر
 * teacher_section. لذا نُشتقّ الصفوف من:
 *   1) subjects.teacher_id → classroom_id  (إسناد المادة = ربط بالصف)
 *   2) teacher_section → section → classroom  (الربط اليدوي الدقيق للقسم)
 * ونأخذ الاتحاد. هذا يضمن أن أي معلم له مادة في صف يرى طلابه فوراً.
 */
class TeacherScopeService
{
    public function __construct(protected TenantContext $tenants) {}

    /** معرّف الصفوف التي يُدرّسها المعلم (من المواد + الأقسام المسندة) */
    public function classroomIds(int $teacherId): array
    {
        $ctxId = $this->tenants->id();

        // 1) صفوف المواد المسندة إليه
        $fromSubjects = DB::table('subjects')
            ->where('teacher_id', $teacherId)
            ->where(function ($q) use ($ctxId) {
                $q->where('tenant_id', $ctxId)->orWhereNull('tenant_id');
            })
            ->whereNotNull('classroom_id')
            ->pluck('classroom_id');

        // 2) صفوف الأقسام المسندة يدوياً (teacher_section)
        $fromSections = DB::table('teacher_section')
            ->where('teacher_section.teacher_id', $teacherId)
            ->where(function ($q) use ($ctxId) {
                $q->where('teacher_section.tenant_id', $ctxId)->orWhereNull('teacher_section.tenant_id');
            })
            ->join('sections', 'sections.id', '=', 'teacher_section.section_id')
            ->pluck('sections.Class_id');

        return $fromSubjects->merge($fromSections)->unique()->values()->all();
    }

    public function classrooms(int $teacherId): Collection
    {
        return Classroom::whereIn('id', $this->classroomIds($teacherId))->get();
    }

    /** معرّفات الأقسام التي يُدرّسها المعلم (كل أقسام صفوفه + الأقسام المسندة يدوياً) */
    public function sectionIds(int $teacherId): array
    {
        $classroomIds = $this->classroomIds($teacherId);
        if (empty($classroomIds)) {
            return [];
        }
        return Section::whereIn('Class_id', $classroomIds)->pluck('id')->all();
    }

    public function sections(int $teacherId): Collection
    {
        $classroomIds = $this->classroomIds($teacherId);
        if (empty($classroomIds)) {
            return collect();
        }
        // بلا eager load: أسماء العلاقات على نموذج Section هي Grades()/My_classs()
        // لا grade/classroom، فالـwith القديم كان يُطلق RelationNotFoundException.
        // نكتفي بأعمدة الجدول (Class_id/Grade_id/id) التي نستخدمها في pluck.
        return Section::whereIn('Class_id', $classroomIds)->get();
    }

    /** المراحل المتاحة للمعلم (من صفوفه) */
    public function gradeIds(int $teacherId): array
    {
        $classroomIds = $this->classroomIds($teacherId);
        if (empty($classroomIds)) {
            return [];
        }
        return Classroom::whereIn('id', $classroomIds)->pluck('Grade_id')->unique()->values()->all();
    }

    /** طلاب المعلم = طلاب صفوفه */
    public function students(int $teacherId): Collection
    {
        $classroomIds = $this->classroomIds($teacherId);
        if (empty($classroomIds)) {
            return collect();
        }
        return Student::with(['gender', 'grade', 'classroom', 'section'])
            ->whereIn('Classroom_id', $classroomIds)
            ->orderBy('id')
            ->get();
    }

    /** هل الصف من صفوف المعلم؟ */
    public function ownsClassroom(int $teacherId, int $classroomId): bool
    {
        $ids = $this->classroomIds($teacherId);
        // إن لم يُسنَد للمعلم أي صف بعد (بيانات غير مكتملة)، نسمح له بالإنشاء
        // كي لا يُحجَب تماماً — يبقى التقييد فعّالاً متى وُجدت إسنادات.
        if (empty($ids)) {
            return true;
        }
        return in_array($classroomId, $ids, true);
    }

    /** هل القسم يقع ضمن صفوف المعلم؟ (قسم من صف يُدرّسه) */
    public function ownsSection(int $teacherId, int $sectionId): bool
    {
        // قسم فارغ/اختياري (واجب/اختبار لكل الصف) — دائماً مسموح.
        if (!$sectionId) {
            return true;
        }
        $section = Section::find($sectionId);
        if (!$section) {
            return false;
        }
        return $this->ownsClassroom($teacherId, (int) $section->Class_id);
    }
}
