<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\Gender;
use App\Models\Nationalitie;
use App\Models\Type_Blood;
use App\Models\Grade;
use App\Models\Classroom;
use App\Models\Section;
use App\Models\My_Parent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Throwable;

/**
 * استيراد بيانات الطلاب من ملف Excel
 *
 * المطور: أحمد المريش
 * المشروع: madrasati - نظام إدارة المدارس
 */
class StudentsImport implements ToCollection, WithHeadingRow, WithValidation, SkipsOnError, SkipsOnFailure
{
    use Importable, SkipsErrors, SkipsFailures;

    /**
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        $matcher = \App\Services\ArabicNameMatcher::class;

        foreach ($rows as $row) {
            $email = trim($row['email'] ?? '');
            // تخطّي الصفوف الفارغة أو صف الرؤوس المكرر (قيمة غير بريدية)
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            // التحقق من وجود البريد الإلكتروني وتفادي التكرار
            if (Student::where('email', $email)->exists()) {
                continue;
            }

            // مطابقة الحقول النصية بالمعرفات الرقمية عبر المطابِق PHP-side
            // (أعمدة Name مخزّنة JSON-string في varchar على Postgres ← Name->ar تفشل).
            $gender       = $matcher::find(Gender::query(), 'Name', $row['gender'] ?? null);
            $nationalitie = $matcher::find(Nationalitie::query(), 'Name', $row['nationality'] ?? null);
            $blood        = $matcher::find(Type_Blood::query(), 'Name', $row['blood_type'] ?? null);
            $grade        = $matcher::find(Grade::query(), 'Name', $row['grade'] ?? null);
            $classroom    = $matcher::find(Classroom::query(), 'Name_Class', $row['classroom'] ?? null);
            $section      = $matcher::find(Section::query(), 'Name_Section', $row['section'] ?? null);
            $parent       = My_Parent::where('email', trim($row['parent_email'] ?? ''))->first();

            if (!$gender || !$nationalitie || !$blood || !$grade || !$classroom || !$section || !$parent) {
                continue;
            }

            Student::create([
                'name' => ['ar' => $row['name_ar'], 'en' => $row['name_en'] ?? $row['name_ar']],
                'email' => $email,
                'password' => Hash::make($row['password'] ?? '12345678'),
                'gender_id' => $gender->id,
                'nationalitie_id' => $nationalitie->id,
                'blood_id' => $blood->id,
                'Date_Birth' => $row['date_birth'],
                'Grade_id' => $grade->id,
                'Classroom_id' => $classroom->id,
                'section_id' => $section->id,
                'parent_id' => $parent->id,
                'academic_year' => $row['academic_year'] ?? date('Y'),
            ]);
        }
    }

    /**
     * قواعد التحقق من صحة البيانات
     */
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'name_ar' => 'required',
            'date_birth' => 'required',
            'gender' => 'required',
            'nationality' => 'required',
            'blood_type' => 'required',
            'grade' => 'required',
            'classroom' => 'required',
            'section' => 'required',
            'parent_email' => 'required|email',
        ];
    }
}
