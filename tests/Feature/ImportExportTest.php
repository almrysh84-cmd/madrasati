<?php

namespace Tests\Feature;

use App\Models\ImportLog;
use App\Models\Student;
use App\Services\EnhancedImportExportService;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Feature 9 — اختبارات الاستيراد/التصدير (مطابقة + upsert + rollback + حد).
 */
class ImportExportTest extends TestCase
{
    public function test_template_columns_for_students(): void
    {
        $svc = app(EnhancedImportExportService::class);
        $cols = $svc->templateColumns('students');
        $this->assertArrayHasKey('name', $cols);
        $this->assertSame(['الاسم', 'Name'], $cols['name']);
    }

    public function test_auto_map_headers_arabic_and_english(): void
    {
        $svc = app(EnhancedImportExportService::class);
        $map = $svc->autoMapHeaders(['الاسم', 'Email', 'المرحلة'], 'students');
        $this->assertSame('name', $map['الاسم']);
        $this->assertSame('email', $map['Email']);
        $this->assertSame('Grade_id', $map['المرحلة']);
    }

    public function test_import_upserts_by_email_and_rollback(): void
    {
        $svc = app(EnhancedImportExportService::class);
        $log = ImportLog::create(['entity' => 'students', 'original_filename' => 't.csv', 'stored_filename' => 't.csv', 'status' => 'processing', 'mode' => 'upsert']);
        $rows = collect([
            ['name' => 'طالب استيراد', 'email' => 'imp_' . uniqid() . '@madrasati.app', 'Grade_id' => 1, 'Classroom_id' => 1, 'section_id' => 1, 'gender_id' => 1, 'nationalitie_id' => 1],
        ]);
        $res = $svc->importRows('students', $rows, 'email', $log);
        $this->assertSame(1, $res['imported']);
        $this->assertDatabaseHas('students', ['email' => $rows->first()['email']]);

        // rollback خلال 24 ساعة
        $deleted = $svc->rollback($log->fresh());
        $this->assertSame(1, $deleted);
        $this->assertDatabaseMissing('students', ['email' => $rows->first()['email']]);
    }

    public function test_rollback_blocks_after_24h(): void
    {
        $log = ImportLog::create(['entity' => 'students', 'original_filename' => 't.csv', 'stored_filename' => 't.csv', 'status' => 'completed', 'rollback_snapshot' => [999]]);
        $log->created_at = now()->subHours(25);
        $log->save();
        $this->assertFalse($log->fresh()->isRollbackable());
    }

    public function test_max_rows_limit(): void
    {
        $this->assertSame(10000, EnhancedImportExportService::MAX_ROWS);
        $this->assertSame(500, EnhancedImportExportService::CHUNK);
    }
}
