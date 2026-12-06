<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * AccountIdentityService — توليد هوية الحسابات دون بريد حقيقي (قاعدة 4 و 5).
 *
 * - اسم دخول متسلسل فريد: STU-ALNOOR-000123 / TCH-ALNOOR-000045 / PAR-ALNOOR-000078
 *   يُولَّد داخل transaction مع قفل صف (FOR UPDATE) على account_sequences +
 *   قيد unique على username في قاعدة البيانات (ضمان مزدوج).
 * - بريد اصطناعي .invalid فريد فقط عند الحاجة (الحقل email NOT NULL تاريخياً).
 * - كلمة مرور مؤقتة عشوائية (تُعرض مرة واحدة، تُجبر التغيير عند أول دخول).
 *
 * لا تستخدم MAX(id)+1 ولا تقرأ آخر رقم خارج قفل/معاملة آمنة.
 */
class AccountIdentityService
{
    public const TYPE_MAP = [
        'student' => 'STU',
        'teacher' => 'TCH',
        'parent'  => 'PAR',
        'user'    => 'USR',
    ];

    /** طول الجزء الرقمي (تصفير يساري). */
    private const SEQ_WIDTH = 6;

    /**
     * يُولّد اسم دخول متسلسلاً فريداً ضمن سياق المدرسة.
     *
     * @param int    $tenantId
     * @param string $type  student|teacher|parent|user
     * @return array [username, syntheticEmail, seqNumber]
     */
    public function generateForTenant(int $tenantId, string $type): array
    {
        $prefix = self::TYPE_MAP[$type] ?? 'USR';
        $tenant = Tenant::find($tenantId);
        $code = $this->schoolCode($tenant, $tenantId);

        // معاملة + قفل صف العدّاد. لو الصف غير موجود نُنشئه داخل المعاملة.
        $seqNumber = DB::transaction(function () use ($tenantId, $prefix) {
            // FOR UPDATE يقفل صف العدّاد ضد القراءات المتزامنة لنفس (tenant,type).
            $row = DB::table('account_sequences')
                ->where('tenant_id', $tenantId)
                ->where('type', $prefix)
                ->lockForUpdate()
                ->first();

            if ($row) {
                $next = $row->last_number + 1;
                DB::table('account_sequences')
                    ->where('tenant_id', $tenantId)
                    ->where('type', $prefix)
                    ->update(['last_number' => $next]);
                return $next;
            }
            // أول حساب من هذا النوع للمدرسة
            DB::table('account_sequences')->insert([
                'tenant_id'   => $tenantId,
                'type'        => $prefix,
                'last_number' => 1,
            ]);
            return 1;
        });

        $username = sprintf('%s-%s-%0' . self::SEQ_WIDTH . 'd', $prefix, $code, $seqNumber);
        $syntheticEmail = $this->syntheticEmail($username, $tenant, $tenantId);

        return [$username, $syntheticEmail, $seqNumber];
    }

    /** رمز المدرسة من slug (uppercase alnum)، أو T{tenantId} إن كان slug غير لاتيني. */
    private function schoolCode(?Tenant $tenant, int $tenantId): string
    {
        $slug = $tenant?->slug ?? '';
        $alnum = preg_replace('/[^A-Za-z0-9]/', '', $slug);
        $alnum = Str::upper($alnum);
        if ($alnum === '') {
            return 'T' . $tenantId;
        }
        // قص لتفادي أسماء دخول طويلة جداً
        return substr($alnum, 0, 12);
    }

    /** بريد اصطناعي فريد على نطاق .invalid (غير قابل للتسليم). */
    public function syntheticEmail(string $username, ?Tenant $tenant, int $tenantId): string
    {
        $slug = $tenant?->slug ?? ('t' . $tenantId);
        $slug = preg_replace('/[^A-Za-z0-9\-]/', '', $slug) ?: ('t' . $tenantId);
        return mb_strtolower($username) . '@' . mb_strtolower($slug) . '.invalid';
    }

    /** كلمة مرور مؤقتة عشوائية (20 حرفاً من مجموعة آمن). */
    public function generateTempPassword(int $length = 20): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789@#$%';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }

    /** هل البريد اصطناعائي (لتمييزه عن البريد الحقيقي ومنع إرسال التواصل إليه)؟ */
    public static function isSynthetic(?string $email): bool
    {
        return $email !== null && str_ends_with($email, '.invalid');
    }
}
