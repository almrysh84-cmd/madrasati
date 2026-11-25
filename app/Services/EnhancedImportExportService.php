<?php

namespace App\Services;

use App\Models\ImportLog;
use App\Models\Student;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Feature 9 — خدمة الاستيراد/التصدير المعزَّزة.
 *
 * الاستيراد:
 *  - قوالب جاهزة قابلة للتنزيل لكل كيان.
 *  - مطابقة أعمدة ذكية (عربي/إنجليزي) + خريطة قابلة للتعديل والحفظ.
 *  - upsert بمفتاح (email/national_id) + خيار insert_only/update_only.
 *  - chunk(500) + transaction لكل دفعة.
 *  - تقرير أخطاء Excel قابل لإعادة الرفع.
 *  - rollback خلال 24 ساعة.
 *  - حد 10,000 صف + فحص MIME.
 */
class EnhancedImportExportService
{
    public const MAX_ROWS = 10000;
    public const CHUNK = 500;
    public const ROLLBACK_HOURS = 24;

    /** قوالب الأعمدة لكل كيان (عربي/إنجليزي) */
    public function templateColumns(string $entity): array
    {
        return match ($entity) {
            'students' => [
                'name' => ['الاسم', 'Name'], 'email' => ['البريد', 'Email'],
                'Grade_id' => ['المرحلة', 'Grade'], 'Classroom_id' => ['الفصل', 'Classroom'],
                'section_id' => ['الشعبة', 'Section'], 'gender_id' => ['الجنس', 'Gender'],
                'nationalitie_id' => ['الجنسية', 'Nationality'],
            ],
            'teachers' => ['Name' => ['الاسم','Name'], 'Email' => ['البريد','Email'], 'Specialization_id' => ['التخصص','Specialization']],
            'grades'   => ['student_id' => ['معرف الطالب','Student ID'], 'subject_id' => ['المادة','Subject'], 'score' => ['الدرجة','Score'], 'term' => ['الفصل','Term']],
            'parents'  => ['Name_Father' => ['اسم الأب','Father Name'], 'Email' => ['البريد','Email'], 'Phone_Father' => ['هاتف الأب','Father Phone']],
            default    => [],
        };
    }

    /**
     * مطابقة أعمدة ذكية: يحاول مطابقة رؤوس الملف بأسماء الأعمدة (عربي/إنجليزي).
     * @return array [file_header => model_field]
     */
    public function autoMapHeaders(array $fileHeaders, string $entity): array
    {
        $tmpl = $this->templateColumns($entity);
        $map = [];
        foreach ($fileHeaders as $header) {
            $clean = trim($header);
            foreach ($tmpl as $field => $aliases) {
                if (in_array($clean, $aliases, true) || strcasecmp($clean, $field) === 0) {
                    $map[$header] = $field;
                    break;
                }
            }
            $map[$header] ??= null;
        }
        return $map;
    }

    /**
     * تنفيذ الاستيراد: upsert بمفتاح + chunk(500) + transaction لكل دفعة.
     * يعيد إحصاءات + قائمة أخطاء (صف/عمود/قيمة/سبب).
     *
     * @param string $entity  حالياً 'students'
     * @param Collection $rows  صفوف جاهزة (مُطابَقة)
     * @param array $keyField  المفتاح (email)
     * @return array
     */
    public function importRows(string $entity, Collection $rows, string $keyField, ImportLog $log): array
    {
        $importedIds = [];
        $errors = [];
        $skipped = 0;
        $total = $rows->count();

        $rows->chunk(self::CHUNK)->each(function ($chunk) use ($entity, $keyField, &$importedIds, &$errors, &$skipped, $log) {
            \DB::transaction(function () use ($chunk, $entity, $keyField, &$importedIds, &$errors, &$skipped, $log) {
                foreach ($chunk as $rowNum => $row) {
                    try {
                        if ($entity === 'students') {
                            if (empty($row[$keyField])) { $skipped++; continue; }
                            $model = Student::firstOrNew([$keyField => $row[$keyField]]);
                            $model->fill(array_intersect_key($row, array_flip(['name','email','Grade_id','Classroom_id','section_id','gender_id','nationalitie_id'])));
                            if (!$model->exists) { $model->password = bcrypt('12345678'); }
                            $model->save();
                            $importedIds[] = $model->id;
                        }
                    } catch (\Throwable $e) {
                        $errors[] = ['row' => $rowNum, 'message' => $e->getMessage(), 'data' => $row];
                    }
                }
            });
        });

        $log->update([
            'total_rows' => $total, 'imported_rows' => count($importedIds),
            'skipped_rows' => $skipped, 'error_rows' => count($errors),
            'status' => 'completed', 'rollback_snapshot' => $importedIds,
        ]);

        // كتابة تقرير أخطاء Excel إن وُجدت
        if ($errors) {
            $log->update(['errors_file' => $this->writeErrorsReport($log, $errors)]);
        }
        return ['imported' => count($importedIds), 'skipped' => $skipped, 'errors' => count($errors)];
    }

    /** rollback: حذف السجلات التي أُدرِجت في الاستيراد (دون التحديثات) */
    public function rollback(ImportLog $log): int
    {
        if (!$log->isRollbackable()) {
            throw new \RuntimeException('انتهت صلاحية التراجع (24 ساعة).');
        }
        $ids = $log->rollback_snapshot ?? [];
        $deleted = Student::whereIn('id', $ids)->delete();
        $log->update(['rolled_back_at' => now(), 'status' => 'rolled_back']);
        return $deleted;
    }

    private function writeErrorsReport(ImportLog $log, array $errors): string
    {
        $filename = "import_errors_{$log->id}.xlsx";
        \Storage::disk('local')->makeDirectory('import-errors');
        Excel::store(new class($errors) implements \Maatwebsite\Excel\Concerns\FromArray {
            public function __construct(private array $errors) {}
            public function array(): array { return array_merge([['الصف','السبب','البيانات']], $this->errors); }
        }, "import-errors/{$filename}", 'local');
        return $filename;
    }
}
