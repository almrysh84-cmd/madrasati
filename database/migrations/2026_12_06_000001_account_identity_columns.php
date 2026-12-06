<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * هوية الحسابات دون بريد حقيقي — قاعدة 4 و 5.
 *
 * - username: اسم دخول متسلسل فريد (STU-ALNOOR-000123) لتسجيل الدخول بدل البريد.
 * - must_change_password: إجبار تغيير كلمة المرور المؤقتة عند أول دخول.
 * - email يصبح nullable: الحسابات بدون بريد حقيقي تستخدم بريداً اصطناعياً .invalid
 *   (يُولَّد فريداً) أو NULL. القيد unique يبقى (NULLs متعددة مسموحة في Postgres).
 * - account_sequences: عدّاد آمن للتزامن لكل (tenant, type) مع قفل صف.
 *
 * متوافق مع البيانات الحالية: لا يمسح/يغير قيماً موجود، يضيف أعمدة nullable فقط.
 */
return new class extends Migration {
    private array $tables = ['users', 'students', 'teachers', 'my__parents'];

    public function up(): void
    {
        foreach ($this->tables as $t) {
            if (!Schema::hasColumn($t, 'username')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->string('username', 80)->nullable()->after('email');
                });
                // قيد unique منفصل (لو العمود أُضيف بعد قيد email الفريد).
                try {
                    DB::statement("CREATE UNIQUE INDEX {$t}_username_unique ON {$t} (username)");
                } catch (\Throwable $e) {
                    // قد يوجد مسبقاً
                }
            }
            if (!Schema::hasColumn($t, 'must_change_password')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->boolean('must_change_password')->default(false);
                });
            }
            // email → nullable (متوافق مع البيانات الحالية)
            if (Schema::hasColumn($t, 'email')) {
                try {
                    DB::statement("ALTER TABLE {$t} ALTER COLUMN email DROP NOT NULL");
                } catch (\Throwable $e) {
                    // قد يكون nullable مسبقاً
                }
            }
        }

        // جدول العدّاد الآمن للتزامن
        if (!Schema::hasTable('account_sequences')) {
            Schema::create('account_sequences', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id');
                $table->string('type', 8); // STU | TCH | PAR | USR
                $table->bigInteger('last_number')->default(0);
                $table->primary(['tenant_id', 'type']);
                $table->index('tenant_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_sequences');
        foreach ($this->tables as $t) {
            if (Schema::hasColumn($t, 'username')) {
                try { DB::statement("DROP INDEX IF EXISTS {$t}_username_unique"); } catch (\Throwable $e) {}
                Schema::table($t, function (Blueprint $table) {
                    $table->dropColumn('username');
                });
            }
            if (Schema::hasColumn($t, 'must_change_password')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->dropColumn('must_change_password');
                });
            }
        }
        // ملاحظة: لا نُعيد email إلى NOT NULL تلقائياً (قد يحوي NULLs الآن) — راجع خطة rollback.
    }
};
