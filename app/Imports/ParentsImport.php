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
            if ($email === '' || My_Parent::where('email', $email)->exists()) {
                continue;
            }

            // مطابقة القيم النصية بالمعرفات الرقمية (الأب + الأم).
            $natF = $this->matchNationality($row['nationality_father'] ?? null);
            $natM = $this->matchNationality($row['nationality_mother'] ?? null);
            $bloodF = $this->matchBlood($row['blood_type_father'] ?? null);
            $bloodM = $this->matchBlood($row['blood_type_mother'] ?? null);
            $relF = $this->matchReligion($row['religion_father'] ?? null);
            $relM = $this->matchReligion($row['religion_mother'] ?? null);

            My_Parent::create([
                'email'               => $email,
                'password'            => Hash::make($row['password'] ?? '12345678'),
                'Name_Father'         => $row['name_father'] ?? '',
                'National_ID_Father'  => $row['national_id_father'] ?? '',
                'Phone_Father'        => $row['phone_father'] ?? '',
                'Job_Father'          => $row['job_father'] ?? '',
                'Nationality_Father_id' => $natF?->id,
                'Blood_Type_Father_id'  => $bloodF?->id,
                'Religion_Father_id'    => $relF?->id,
                'Address_Father'      => $row['address_father'] ?? '',
                'Name_Mother'         => $row['name_mother'] ?? '',
                'National_ID_Mother'  => $row['national_id_mother'] ?? '',
                'Phone_Mother'        => $row['phone_mother'] ?? '',
                'Job_Mother'          => $row['job_mother'] ?? '',
                'Nationality_Mother_id' => $natM?->id,
                'Blood_Type_Mother_id'  => $bloodM?->id,
                'Religion_Mother_id'    => $relM?->id,
            ]);
        }
    }

    private function matchNationality($name)
    {
        if (!$name) return null;
        return Nationalitie::where('Name->ar', $name)->orWhere('Name->en', $name)->first();
    }

    private function matchBlood($name)
    {
        if (!$name) return null;
        return Type_Blood::where('Name', $name)->first();
    }

    private function matchReligion($name)
    {
        if (!$name) return null;
        return Religion::where('Name->ar', $name)->orWhere('Name->en', $name)->first();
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
