<?php

namespace App\Repository;

use App\Models\Backup;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * مستودع النسخ الاحتياطي — serverless-safe.
 *
 * المشكلة على Vercel: قرص `local` (storage_path) للقراءة فقط، و`pg_dump`/
 * `mysqldump` غير متوفرة في بيئة serverless. فالحل:
 *  - ناسك DB أصلي بـPHP: يطوف كل الجداول، يولّد عبارات INSERT صالحة،
 *    ويضغط الناتج بـgzip، ويخزّنه في جدول `backups` (نفس قاعدة البيانات).
 *  - التنزيل/الحذف من/إلى الجدول نفسه.
 *
 * المطور: أحمد المريش — madrasati.
 */
class BackupRepository implements BackupRepositoryInterface
{
    /** جداول تشغيلية لا تُنسخ احتياطياً (بيانات عابرة/ضخمة). */
    protected const EXCLUDED_TABLES = [
        'backups', 'migrations', 'jobs', 'failed_jobs', 'sessions',
        'cache', 'cache_locks', 'telescope_entries', 'telescope_entries_tags',
        'telescope_monitoring', 'activity_log', 'personal_access_tokens',
        'password_resets', 'file_blobs',
    ];

    /** @var int عدد الصفوف في آخر تفريغ */
    protected $lastRows = 0;
    /** @var int عدد الجداول في آخر تفريغ */
    protected $lastTables = 0;

    /**
     * عرض قائمة النسخ الاحتياطية المتاحة (من DB).
     */
    public function index()
    {
        $backups = Backup::orderByDesc('id')
            ->get(['id', 'name', 'filename', 'size', 'rows', 'tables', 'created_at'])
            ->map(function ($b) {
                return [
                    'name'       => $b->name,
                    'filename'   => $b->filename,
                    'size'       => $this->formatSize($b->size),
                    'size_bytes' => $b->size,
                    'rows'       => $b->rows,
                    'tables'     => $b->tables,
                    'date'       => $b->created_at ? $b->created_at->format('Y-m-d H:i:s') : null,
                ];
            })->all();

        $totalSize = array_sum(array_column($backups, 'size_bytes'));
        $totalSizeFormatted = $this->formatSize($totalSize);

        return view('pages.Backup.index', compact('backups', 'totalSizeFormatted'));
    }

    /**
     * إنشاء نسخة احتياطية جديدة: تفريغ SQL مضغوط يُحفظ في DB.
     */
    public function create()
    {
        try {
            $sql = $this->dumpDatabase();
            $gzipped = gzencode($sql, 9);

            $stamp = now()->format('Y-m-d_H-i-s');
            $filename = "madrasati_backup_{$stamp}.sql.gz";
            $name = "نسخة احتياطية {$stamp}";
            $size = strlen($gzipped);
            $hex = bin2hex($gzipped);

            // pgsql bytea: لا يقبل ربط binary مباشرة (UTF8 error)، فنُمرّر hex
            // ونستخدم decode(?, 'hex'). على mysql نربط الثنائي مباشرة.
            $conn = DB::connection();
            if ($conn->getDriverName() === 'pgsql') {
                $id = DB::table('backups')->insertGetId([
                    'name'       => $name,
                    'filename'   => $filename,
                    'size'       => $size,
                    'file_data'  => DB::raw("decode('{$hex}', 'hex')"),
                    'rows'       => $this->lastRows,
                    'tables'     => $this->lastTables,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $id = DB::table('backups')->insertGetId([
                    'name'       => $name,
                    'filename'   => $filename,
                    'size'       => $size,
                    'file_data'  => $gzipped,
                    'rows'       => $this->lastRows,
                    'tables'     => $this->lastTables,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            toastr()->success('تم إنشاء النسخة الاحتياطية بنجاح (' . $this->formatSize($size) . ')');
            return redirect()->back();
        } catch (\Throwable $e) {
            toastr()->error('حدث خطأ أثناء إنشاء النسخة الاحتياطية: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * تنزيل نسخة احتياطية (stream من DB).
     */
    public function download($fileName)
    {
        // اقرأ file_data مباشرة لتجنب أي casting لـEloquent على bytea.
        $row = DB::table('backups')->where('filename', $fileName)->first();
        if (!$row) {
            abort(404, 'النسخة الاحتياطية غير موجودة');
        }

        $data = $this->readBytea($row->file_data);

        return response()->streamDownload(function () use ($data) {
            echo $data;
        }, $row->filename, [
            'Content-Type'        => 'application/gzip',
            'Content-Disposition' => 'attachment; filename="' . $row->filename . '"',
        ]);
    }

    /**
     * حذف نسخة احتياطية (AJAX).
     */
    public function delete($fileName)
    {
        $ok = DB::table('backups')->where('filename', $fileName)->delete();
        if (!$ok) {
            return response()->json(['success' => false, 'message' => 'النسخة الاحتياطية غير موجودة'], 404);
        }
        return response()->json(['success' => true, 'message' => 'تم حذف النسخة الاحتياطية بنجاح']);
    }

    /**
     * قراءة عمود bytea من pgsql: قد يعود كسلسلة hex مسبوقة بـ\x،
     * أو كـresource stream، أو كسلسلة ثنائية خام.
     */
    protected function readBytea($value): string
    {
        if (is_resource($value)) {
            return stream_get_contents($value);
        }
        if (is_string($value) && str_starts_with($value, '\\x')) {
            return hex2bin(substr($value, 2));
        }
        return (string) $value;
    }

    /**
     * تفريغ قاعدة البيانات إلى نص SQL صالح (INSERT statements).
     * يعمل على PostgreSQL و MySQL عبر PDO، بلا حاجة لـpg_dump/mysqldump.
     */
    protected function dumpDatabase(): string
    {
        /** @var ConnectionInterface $conn */
        $conn = DB::connection();
        $driver = $conn->getDriverName(); // pgsql | mysql
        $schema = $conn->getDatabaseName();

        $tables = $this->listTables($conn, $driver);
        $tables = array_values(array_filter($tables, fn ($t) => !in_array($t, self::EXCLUDED_TABLES)));

        $out = "-- madrasati database backup\n";
        $out .= "-- generated: " . now()->toDateTimeString() . "\n";
        $out .= "-- driver: {$driver}, database: {$schema}\n";
        $out .= "-- tables: " . count($tables) . "\n\n";
        if ($driver === 'pgsql') {
            $out .= "SET session_replication_role = 'replica';\n"; // تعطيل FK checks
        }

        $totalRows = 0;
        foreach ($tables as $table) {
            $out .= "\n-- Table: {$table}\n";
            [$cols, $types] = $this->columns($conn, $driver, $table);

            // أفرغ الجدول قبل الإدراج (إعادة تخزين نظيفة)
            $qtable = $driver === 'pgsql' ? "\"{$table}\"" : "`{$table}`";
            $out .= "TRUNCATE TABLE {$qtable}" . ($driver === 'pgsql' ? ' RESTART IDENTITY CASCADE' : '') . ";\n";

            $rows = $conn->table($table)->select($cols)->get();
            $totalRows += $rows->count();

            $colsList = implode(', ', array_map(fn ($c) => $driver === 'pgsql' ? "\"{$c}\"" : "`{$c}`", $cols));
            foreach ($rows as $row) {
                $values = [];
                foreach ($cols as $i => $c) {
                    $values[] = $this->quote($row->{$c} ?? null, $types[$i], $driver);
                }
                $valsList = implode(', ', $values);
                $out .= "INSERT INTO {$qtable} ({$colsList}) VALUES ({$valsList});\n";
            }
            $out .= "-- {$table}: {$rows->count()} row(s)\n";
        }

        if ($driver === 'pgsql') {
            $out .= "\nSET session_replication_role = 'origin';\n";
        }
        $out .= "-- end of backup (rows={$totalRows})\n";

        $this->lastRows = $totalRows;
        $this->lastTables = count($tables);

        return $out;
    }

    /** قائمة أسماء الجداول. */
    protected function listTables(ConnectionInterface $conn, string $driver): array
    {
        if ($driver === 'pgsql') {
            $rows = $conn->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");
            return array_map(fn ($r) => $r->tablename, $rows);
        }
        // mysql
        $rows = $conn->select("SHOW TABLES");
        $out = [];
        foreach ($rows as $r) {
            $arr = (array) $r;
            $out[] = reset($arr);
        }
        return $out;
    }

    /**
     * أعمدة الجدول وأنواعها (لتمييز bytea/boolean).
     * @return array{0:string[],1:string[]}
     */
    protected function columns(ConnectionInterface $conn, string $driver, string $table): array
    {
        if ($driver === 'pgsql') {
            $rows = $conn->select(
                "SELECT column_name, data_type FROM information_schema.columns
                 WHERE table_schema='public' AND table_name=? ORDER BY ordinal_position",
                [$table]
            );
            $cols = array_map(fn ($r) => $r->column_name, $rows);
            $types = array_map(fn ($r) => $r->data_type, $rows);
            return [$cols, $types];
        }
        // mysql
        $rows = $conn->select("SHOW COLUMNS FROM `{$table}`");
        $cols = array_map(fn ($r) => $r->Field, $rows);
        $types = array_map(fn ($r) => $r->Type, $rows);
        return [$cols, $types];
    }

    /** اقتباس قيمة بصيغة SQL حسب النوع. */
    protected function quote($val, string $type, string $driver): string
    {
        if ($val === null) return 'NULL';
        $t = strtolower($type);

        // bytea / blob → hex
        if (in_array($t, ['bytea','blob','longblob','mediumblob','binary','varbinary']) ||
            Str::contains($t, ['blob','binary'])) {
            $hex = bin2hex((string) $val);
            return $driver === 'pgsql' ? "decode('{$hex}','hex')" : "x'{$hex}'";
        }
        // boolean
        if (in_array($t, ['boolean','bool']) || $t === 'boolean') {
            return $val ? 'TRUE' : 'FALSE';
        }
        // numeric
        if (Str::startsWith($t, ['int','bigint','smallint','numeric','decimal','float','double','real','mediumint','tinyint'])) {
            return is_numeric($val) ? (string) $val : 'NULL';
        }
        // default: string (يشمل json/jsonb/text/varchar/timestamp)
        $escaped = str_replace("'", "''", (string) $val);
        return "'{$escaped}'";
    }

    /**
     * تنسيق حجم الملف بصيغة مقروءة.
     */
    protected function formatSize($bytes)
    {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576)    return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)       return number_format($bytes / 1024, 2) . ' KB';
        return $bytes . ' B';
    }
}
