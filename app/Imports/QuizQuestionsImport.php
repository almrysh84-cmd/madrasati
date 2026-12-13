<?php

namespace App\Imports;

use App\Models\Question;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

/**
 * استيراد أسئلة اختبار من ملف Excel (قالب المعلم) — تُرفق مباشرة لاختبار معين.
 *
 * ملاحظة: نقرأ صف العناوين يدوياً بدل WithHeadingRow — مُنسّق العناوين الافتراضي
 * (slug) يزيل الحروف العربية فيصبح المفتاح فارغاً ولا يُقرأ أي عمود.
 *
 * أعمدة القالب:
 *  نص السؤال | نوع السؤال | الخيار 1 | الخيار 2 | الخيار 3 | الخيار 4 |
 *  الإجابة الصحيحة | الدرجة
 *
 * - النوع: «اختيار من متعدد» (أو فارغ) → mcq_single من الخيارات 1-4،
 *   «صح / خطأ» (أو tf) → true_false بخياري صح/خطأ.
 * - الدرجة الافتراضية 0.5 إن تُركت فارغة (اختبار من 15 بمقدار 30 سؤالاً).
 * - الأسئلة المعطوبة (نص مفقود/إجابة غير مطابقة) تُجمع في الأخطاء ولا تُوقف الاستيراد.
 */
class QuizQuestionsImport implements ToCollection
{
    public $inserted = 0;
    public $errors = [];

    protected $quizzeId;
    protected $tenantId;

    public function __construct($quizzeId, $tenantId)
    {
        $this->quizzeId = $quizzeId;
        $this->tenantId = $tenantId;
    }

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) {
            $this->errors[] = 'الملف فارغ';
            return;
        }

        // صف العناوين يدوياً: تطبيع المسافات والحذف
        $headers = collect($rows->first())->map(function ($h) {
            return trim(preg_replace('/\s+/u', ' ', (string) $h));
        });

        $col = function (Collection $values, string $name) use ($headers) {
            $idx = $headers->search($name);
            if ($idx === false || $idx === null) {
                return '';
            }
            return trim((string) ($values[$idx] ?? ''));
        };

        $line = 1;
        foreach ($rows->skip(1) as $values) {
            $line++;

            $title = $col($values, 'نص السؤال');
            if ($title === '') {
                continue; // صف فارغ — تجاهل بصمت
            }

            $typeRaw = $col($values, 'نوع السؤال');
            $isTF = preg_match('/(صح|خطأ|true|false|tf)/iu', $typeRaw) === 1;

            $rightRaw = $col($values, 'الإجابة الصحيحة');
            if ($rightRaw === '') {
                $this->errors[] = "صف {$line}: «{$title}» بدون إجابة صحيحة — تم تجاهله";
                continue;
            }

            if ($isTF) {
                $norm = mb_strtolower($rightRaw, 'UTF-8');
                if (preg_match('/(صح|true|√|✓)/u', $norm)) {
                    $right = 'صح';
                } elseif (preg_match('/(خطأ|false|×|x)/u', $norm)) {
                    $right = 'خطأ';
                } else {
                    $this->errors[] = "صف {$line}: «{$title}» إجابة صح/خطأ غير مفهومة («{$rightRaw}») — تم تجاهله";
                    continue;
                }
                $answers = 'صح - خطأ';
                $questionType = 'true_false';
            } else {
                $options = [];
                for ($i = 1; $i <= 4; $i++) {
                    $opt = $col($values, 'الخيار ' . $i);
                    if ($opt !== '') {
                        $options[] = $opt;
                    }
                }
                if (count($options) < 2) {
                    $this->errors[] = "صف {$line}: «{$title}» يحتاج خيارين على الأقل — تم تجاهله";
                    continue;
                }
                $right = null;
                foreach ($options as $opt) {
                    if (mb_strtolower($opt, 'UTF-8') === mb_strtolower($rightRaw, 'UTF-8')) {
                        $right = $opt;
                        break;
                    }
                }
                if ($right === null) {
                    // جرّب مطابقة برقم الخيار (أ/ب/ج/د أو 1-4 أو a-d)
                    $map = ['أ' => 0, 'ا' => 0, 'a' => 0, '1' => 0,
                            'ب' => 1, 'b' => 1, '2' => 1,
                            'ج' => 2, 'c' => 2, '3' => 2,
                            'د' => 3, 'd' => 3, '4' => 3];
                    $key = mb_strtolower($rightRaw, 'UTF-8');
                    if (isset($map[$key]) && isset($options[$map[$key]])) {
                        $right = $options[$map[$key]];
                    }
                }
                if ($right === null) {
                    $this->errors[] = "صف {$line}: «{$title}» الإجابة «{$rightRaw}» ليست من الخيارات — تم تجاهله";
                    continue;
                }
                $answers = implode(' - ', $options);
                $questionType = 'mcq_single';
            }

            $scoreRaw = $col($values, 'الدرجة');
            $score = is_numeric($scoreRaw) && (float) $scoreRaw > 0 ? (float) $scoreRaw : 0.5;

            Question::create([
                'title'         => $title,
                'answers'       => $answers,
                'right_answer'  => $right,
                'score'         => $score,
                'quizze_id'     => $this->quizzeId,
                'tenant_id'     => $this->tenantId,
                'question_type' => $questionType,
            ]);
            $this->inserted++;
        }
    }
}
