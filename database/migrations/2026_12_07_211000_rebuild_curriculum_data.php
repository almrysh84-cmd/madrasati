<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Subject;

/**
 * إعادة بناء بيانات المنهج التشغيلي حسب المواصفات المعتمدة:
 *
 *  المراحل (grades): 3 — الابتدائية، الإعدادية، الثانوية.
 *  الصفوف (classrooms): 12 — الأول..السادس الابتدائي، الأول..الثالث الإعدادي، الأول..الثالث الثانوي.
 *  الأقسام (sections): للثانوية علمي/أدبي، ولغيرها أ/ب.
 *  الفصول الدراسية (subjects.term): 1 (الأول) و 2 (الثاني) — قوائم مستقلة.
 *  المواد:
 *    - صفوف 1–9: 7 مواد (قرآن، إسلامية، عربية، إنجليزية، رياضيات، علوم، اجتماعيات).
 *    - الأول الثانوي (10): 11 مادة عامة (لا تخصص قسم).
 *    - الثاني/الثالث الثانوي (11،12): علمي 8 مواد + أدبي 7 مواد.
 *    - 4 مواد غير مفعّلة (is_active=false) في السجل: تربية فنية، تربية بدنية، حاسوب، سلوك.
 *
 * آمن للتشغيل المتكرر (idempotent): يعيد ضبط الجداول لنفس الحالة المعتمدة.
 */
return new class extends Migration {

    /** أسماء المواد (ar => en). */
    private array $subjectNames = [
        'القرآن الكريم'      => 'Holy Quran',
        'التربية الإسلامية'  => 'Islamic Education',
        'اللغة العربية'      => 'Arabic Language',
        'اللغة الإنجليزية'   => 'English Language',
        'الرياضيات'          => 'Mathematics',
        'العلوم'             => 'Science',
        'الاجتماعيات'        => 'Social Studies',
        'الفيزياء'           => 'Physics',
        'الكيمياء'           => 'Chemistry',
        'الأحياء'            => 'Biology',
        'الجغرافيا'          => 'Geography',
        'التاريخ'            => 'History',
        'المجتمع المدني'     => 'Civil Society',
    ];

    /** المواد غير المفعّلة (ar => en). */
    private array $inactiveSubjects = [
        'التربية الفنية'   => 'Art Education',
        'التربية البدنية'  => 'Physical Education',
        'الحاسوب'         => 'Computer Science',
        'السلوك'          => 'Behavior',
    ];

    /** توزيع المواد حسب الصف (classroom_id => [section_key => [subject_ars]]). section_key 'general' = لا قسم. */
    private function distribution(): array
    {
        $g19 = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'العلوم', 'الاجتماعيات'];
        $g10 = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'الفيزياء', 'الكيمياء', 'الأحياء', 'الجغرافيا', 'التاريخ', 'المجتمع المدني'];
        $sci = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'الفيزياء', 'الكيمياء', 'الأحياء'];
        $lit = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'الجغرافيا', 'التاريخ'];

        // classroom_id => [section_name_ar => [subjects]] ; 'general' = بلا قسم.
        return [
            // ابتدائي (1–6)
            2  => ['general' => $g19], 4  => ['general' => $g19], 5  => ['general' => $g19],
            6  => ['general' => $g19], 7  => ['general' => $g19], 8  => ['general' => $g19],
            // إعدادي (7–9)
            9  => ['general' => $g19], 10 => ['general' => $g19], 11 => ['general' => $g19],
            // ثانوي
            12 => ['general' => $g10],          // الأول الثانوي (10) عام
            13 => ['علمي' => $sci, 'أدبي' => $lit], // الثاني الثانوي (11)
            14 => ['علمي' => $sci, 'أدبي' => $lit], // الثالث الثانوي (12)
        ];
    }

    /** أسماء الصفوف الكنسية (classroom_id => [ar, en]). */
    private function classroomNames(): array
    {
        return [
            2  => ['الأول الابتدائي',   'First Primary'],
            4  => ['الثاني الابتدائي',  'Second Primary'],
            5  => ['الثالث الابتدائي',  'Third Primary'],
            6  => ['الرابع الابتدائي',  'Fourth Primary'],
            7  => ['الخامس الابتدائي',  'Fifth Primary'],
            8  => ['السادس الابتدائي',  'Sixth Primary'],
            9  => ['الأول الإعدادي',    'First Preparatory'],
            10 => ['الثاني الإعدادي',   'Second Preparatory'],
            11 => ['الثالث الإعدادي',   'Third Preparatory'],
            12 => ['الأول الثانوي',     'First Secondary'],
            13 => ['الثاني الثانوي',    'Second Secondary'],
            14 => ['الثالث الثانوي',    'Third Secondary'],
        ];
    }

    private function jname(string $ar, string $en): string
    {
        return json_encode(['ar' => $ar, 'en' => $en], JSON_UNESCAPED_UNICODE);
    }

    public function up(): void
    {
        // 0) اسمح بـ grade_id فارغ للمواد المعطّلة في السجل (بلا صف محدد)، مع حفظ الـFK (nullOnDelete).
        if (Schema::hasColumn('subjects', 'grade_id')) {
            try { Schema::table('subjects', function (Blueprint $t) { $t->dropForeign(['grade_id']); }); } catch (\Throwable $e) {}
            Schema::table('subjects', function (Blueprint $t) {
                $t->unsignedBigInteger('grade_id')->nullable()->change();
            });
            try {
                Schema::table('subjects', function (Blueprint $t) {
                    $t->foreign('grade_id')->references('id')->on('grades')->nullOnDelete();
                });
            } catch (\Throwable $e) {}
        }

        // 1) تنظيف الصف المكرر (classroom 3 "الصف الأول الابتدائية") — لا طلاب ولا مواد فيه.
        $dupSections = DB::table('sections')->where('Class_id', 3)->pluck('id');
        if ($dupSections->isNotEmpty()) {
            DB::table('students')->whereIn('section_id', $dupSections)->update(['section_id' => null]);
            DB::table('sections')->whereIn('id', $dupSections)->delete();
        }
        DB::table('classrooms')->where('id', 3)->delete();

        // 2) ضبط أسماء الصفوف الكنسية الـ12.
        foreach ($this->classroomNames() as $cid => [$ar, $en]) {
            DB::table('classrooms')->where('id', $cid)->update([
                'Name_Class' => $this->jname($ar, $en),
            ]);
        }

        // 3) أقسام الثانوي: أ → علمي، ب → أدبي (للفصول 12،13،14).
        foreach ([12, 13, 14] as $cid) {
            $secs = DB::table('sections')->where('Class_id', $cid)->get();
            foreach ($secs as $s) {
                $n = json_decode($s->Name_Section, true);
                $ar = $n['ar'] ?? '';
                if (in_array($ar, ['علمي', 'أدبي'], true)) continue; // already renamed
                // القسم الأول (أ/ا) → علمي، وإلا → أدبي.
                $isFirst = in_array($ar, ['أ', 'ا', 'A'], true);
                $newAr = $isFirst ? 'علمي' : 'أدبي';
                $newEn = $isFirst ? 'Scientific' : 'Literary';
                DB::table('sections')->where('id', $s->id)->update([
                    'Name_Section' => $this->jname($newAr, $newEn),
                ]);
            }
            // إن لم يوجد قسما علمي/أدبي لهذا الفصل، أنشئهما.
            $existing = DB::table('sections')->where('Class_id', $cid)->get()
                ->map(fn($s) => json_decode($s->Name_Section, true)['ar'] ?? '')->toArray();
            $gradeId = DB::table('classrooms')->where('id', $cid)->value('Grade_id');
            $tenant  = DB::table('classrooms')->where('id', $cid)->value('tenant_id');
            if (!in_array('علمي', $existing)) {
                DB::table('sections')->insert([
                    'Name_Section' => $this->jname('علمي', 'Scientific'),
                    'Status' => 1, 'Grade_id' => $gradeId, 'Class_id' => $cid,
                    'tenant_id' => $tenant, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if (!in_array('أدبي', $existing)) {
                DB::table('sections')->insert([
                    'Name_Section' => $this->jname('أدبي', 'Literary'),
                    'Status' => 1, 'Grade_id' => $gradeId, 'Class_id' => $cid,
                    'tenant_id' => $tenant, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // 4) امسح كل المواد التشغيلية القديمة وأعد زرعها حسب التوزيع.
        DB::table('subjects')->delete();

        $tenant = DB::table('grades')->value('tenant_id') ?: 1;
        $now = now();
        $rows = [];

        foreach ($this->distribution() as $cid => $sections) {
            $gradeId = DB::table('classrooms')->where('id', $cid)->value('Grade_id');
            foreach ($sections as $sectionAr => $subjectArs) {
                $sectionId = null;
                if ($sectionAr !== 'general') {
                    $sec = DB::table('sections')->where('Class_id', $cid)->get()
                        ->first(fn($s) => (json_decode($s->Name_Section, true)['ar'] ?? '') === $sectionAr);
                    $sectionId = $sec?->id;
                }
                foreach ($subjectArs as $ar) {
                    $en = $this->subjectNames[$ar] ?? $ar;
                    foreach ([1, 2] as $term) {
                        $rows[] = [
                            'name'         => $this->jname($ar, $en),
                            'grade_id'     => $gradeId,
                            'classroom_id' => $cid,
                            'section_id'   => $sectionId,
                            'term'         => $term,
                            'is_active'    => true,
                            'teacher_id'   => null,
                            'tenant_id'    => $tenant,
                            'created_at'   => $now, 'updated_at' => $now,
                        ];
                    }
                }
            }
        }

        // 5) المواد غير المفعّلة في السجل (is_active=false، بلا صف/فصل) — متاحة للتفعيل لاحقاً.
        foreach ($this->inactiveSubjects as $ar => $en) {
            $rows[] = [
                'name'         => $this->jname($ar, $en),
                'grade_id'     => null,
                'classroom_id' => null,
                'section_id'   => null,
                'term'         => 1,
                'is_active'    => false,
                'teacher_id'   => null,
                'tenant_id'    => $tenant,
                'created_at'   => $now, 'updated_at' => $now,
            ];
        }

        // أدرج على دفعات.
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('subjects')->insert($chunk);
        }
    }

    public function down(): void
    {
        // لا استعادة آمنة؛ البيانات تُعاد زرعها عبر up() مرة أخرى.
    }
};
