<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * ArabicNameMatcher — مطابقة أسماء JSON المخزّنة في أعمدة varchar على Postgres.
 *
 * المشكلة: أعمدة مثل genders.Name / grades.Name تخزّن JSON نصي
 * ({"ar":"...","en":"..."}) في عمود character varying. استعلام Laravel
 * «Name->ar» يُترجَم إلى «->>'ar'» الذي يفشل على varchar (يحتاج jsonb).
 * كما أن الموديلات بلا cast/trait قابل للترجمة، فـgetTranslation() لا يفك JSON.
 *
 * الحل: جلب كل صفوف الجدول المرجعي الصغير دفعة واحدة، فك JSON يدوياً،
 * ومطابقة القيمة بعد تطبيع عربي (ة↔ه، أإآ↔ا، ى↔ي، إزالة الـ«ال»، تشكيل).
 * يُحاول التطابق التام أولاً ثم الاحتواء (لفروق مثل «إسلامية» ⊂ «التربية الإسلامية»).
 */
class ArabicNameMatcher
{
    /** خَزن القوائم المحلولة لكل (model,column,tenant) لتجنّب إعادة الاستعلام. */
    private static array $cache = [];

    /**
     * تطبيع نص عربي للمطابقة المتسامحة.
     */
    public static function normalize(?string $s): string
    {
        if ($s === null) return '';
        $s = trim($s);
        // إزالة التشكيل
        $s = preg_replace('/[\x{064B}-\x{0652}\x{0670}]/u', '', $s);
        // إزالة التطويل
        $s = str_replace('ـ', '', $s);
        // توحيد الألف
        $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
        // توحيد الياء
        $s = str_replace(['ى', 'ئ'], 'ي', $s);
        // توحيد التاء المربوطة
        $s = str_replace('ة', 'ه', $s);
        // إزالة «ال» التعريف في البداية (مكرر إن تكرر)
        $s = preg_replace('/^ال/u', '', $s);
        $s = preg_replace('/^ال/u', '', $s);
        // إزالة المسافات الزائدة
        $s = preg_replace('/\s+/u', ' ', $s);
        $s = trim($s);
        // lowercase للنصوص اللاتينية
        $s = mb_strtolower($s, 'UTF-8');
        return $s;
    }

    /**
     * فك قيمة عمود JSON نصي إلى [ar,en]. إن لم يكن JSON يُرجع القيمة في 'ar'.
     *
     * @param  mixed  $raw  قيمة العمود الخام من DB
     * @return array{ar:string,en:string}
     */
    public static function decodeName(mixed $raw): array
    {
        if ($raw === null) return ['ar' => '', 'en' => ''];
        if (is_array($raw)) {
            return ['ar' => (string)($raw['ar'] ?? ''), 'en' => (string)($raw['en'] ?? '')];
        }
        $s = (string)$raw;
        $dec = json_decode($s, true);
        if (is_array($dec)) {
            return ['ar' => (string)($dec['ar'] ?? ''), 'en' => (string)($dec['en'] ?? '')];
        }
        // نص عادي (مثل Type_Blood: "O+")
        return ['ar' => $s, 'en' => $s];
    }

    /**
     * ابحث عن أول سجل يطابق اسمه القيمة المعطاة.
     *
     * @param  Builder  $query       استعلام محدود مسبقاً (مثلاً tenant_id)
     * @param  string   $column      عمود الاسم (Name / Name_Class / Name_Section)
     * @param  string   $value       القيمة من القالب
     * @return object|null           أول سجل مطابق (أو null)
     */
    public static function find(Builder $query, string $column, ?string $value): ?object
    {
        if ($value === null || trim($value) === '') return null;

        $model = $query->getModel();
        $cacheKey = get_class($model) . '|' . $column . '|' . md5($query->toSql() . json_encode($query->getBindings()));

        if (!isset(self::$cache[$cacheKey])) {
            $rows = [];
            // toBase() ← نتجنّب accessors الموديل (مثل getNameAttribute الذي يُرجع
            // قيمة لغة واحدة فقط) ونأخذ قيمة العمود الخام (JSON string) من DB.
            foreach ($query->toBase()->get() as $r) {
                $raw = $r->{$column} ?? null;
                $d = self::decodeName($raw);
                $rows[] = [
                    'row' => $r,
                    'ar' => self::normalize($d['ar']),
                    'en' => self::normalize($d['en']),
                    'ar_raw' => $d['ar'],
                ];
            }
            self::$cache[$cacheKey] = $rows;
        }

        $target = self::normalize($value);

        // 1) تطابق تام (ar أو en)
        foreach (self::$cache[$cacheKey] as $e) {
            if ($e['ar'] === $target || $e['en'] === $target) {
                return $e['row'];
            }
        }
        // 2) احتواء (لفروق مثل «إسلامية» ⊂ «التربية الإسلامية»)
        foreach (self::$cache[$cacheKey] as $e) {
            if ($target !== '' && (
                str_contains($e['ar'], $target) || str_contains($target, $e['ar']) ||
                str_contains($e['en'], $target) || str_contains($target, $e['en'])
            )) {
                return $e['row'];
            }
        }
        return null;
    }

    /** مسح الذاكرة المؤقتة (بين عمليات الاستيراد المختلفة). */
    public static function flushCache(): void
    {
        self::$cache = [];
    }
}
