<?php

namespace App\Imports;

use App\Models\My_Parent;
use App\Models\Nationalitie;
use App\Models\Type_Blood;
use App\Models\Religion;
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

/**
 * استيراد بيانات أولياء الأمور من ملف Excel.
 * الأعمدة: email, password, Name_Father/Mother + حقول الأب/الأم المرجعية.
 */
class ParentsImport implements ToCollection, WithHeadingRow, WithValidation, SkipsOnError, SkipsOnFailure
{
    use Importable, SkipsErrors, SkipsFailures;

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $email = trim($row['email'] ?? '');
            // تخطّي الصفوف الفارغة أو صف الرؤوس المكرر
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (My_Parent::where('email', $email)->exists()) {
                continue;
            }

            // مطابقة القيم النصية بالمعرفات الرقمية (الأب + الأم) عبر المطابِق PHP-side
            // (أعمدة Name مخزّنة JSON-string في varchar على Postgres ← Name->ar تفشل).
            $natF = $this->matchNationality($row['nationality_father'] ?? null);
            $natM = $this->matchNationality($row['nationality_mother'] ?? null);
            $bloodF = $this->matchBlood($row['blood_type_father'] ?? null);
            $bloodM = $this->matchBlood($row['blood_type_mother'] ?? null);
            $relF = $this->matchReligion($row['religion_father'] ?? null);
            $relM = $this->matchReligion($row['religion_mother'] ?? null);

            // كل أعمدة *_id و Passport_ID_* في my__parents NOT NULL ← إن فشل أي
            // تطابق، تخطَّى الصف بدل أن يُفشل الاستيراد كله بـNOT NULL violation.
            if (!$natF || !$natM || !$bloodF || !$bloodM || !$relF || !$relM) {
                continue;
            }

            // Passport_ID غير موجود في القالب ← نستخدم National_ID احتياطاً (NOT NULL).
            $passF = $row['national_id_father'] ?? '';
            $passM = $row['national_id_mother'] ?? '';

            My_Parent::create([
                'email'               => $email,
                'password'            => Hash::make($row['password'] ?? '12345678'),
                'Name_Father'         => $row['name_father'] ?? '',
                'National_ID_Father'  => $row['national_id_father'] ?? '',
                'Passport_ID_Father'  => $passF,
                'Phone_Father'        => $row['phone_father'] ?? '',
                'Job_Father'          => $row['job_father'] ?? '',
                'Nationality_Father_id' => $natF->id,
                'Blood_Type_Father_id'  => $bloodF->id,
                'Religion_Father_id'    => $relF->id,
                'Address_Father'      => $row['address_father'] ?? '',
                'Name_Mother'         => $row['name_mother'] ?? '',
                'National_ID_Mother'  => $row['national_id_mother'] ?? '',
                'Passport_ID_Mother'  => $passM,
                'Phone_Mother'        => $row['phone_mother'] ?? '',
                'Job_Mother'          => $row['job_mother'] ?? '',
                'Nationality_Mother_id' => $natM->id,
                'Blood_Type_Mother_id'  => $bloodM->id,
                'Religion_Mother_id'    => $relM->id,
                'Address_Mother'      => $row['address_mother'] ?? ($row['address_father'] ?? ''),
            ]);
        }
    }

    private function matchNationality($name)
    {
        return \App\Services\ArabicNameMatcher::find(Nationalitie::query(), 'Name', $name);
    }

    private function matchBlood($name)
    {
        return \App\Services\ArabicNameMatcher::find(Type_Blood::query(), 'Name', $name);
    }

    private function matchReligion($name)
    {
        return \App\Services\ArabicNameMatcher::find(Religion::query(), 'Name', $name);
    }

    public function rules(): array
    {
        return [
            'email'       => 'required|email',
            'name_father' => 'required',
            'name_mother' => 'required',
        ];
    }
}
