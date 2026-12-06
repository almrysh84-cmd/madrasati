<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudents extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name_ar' => 'required',
            'name_en' => 'required',
            // بريد/كلمة مرور اختيارية: عند غيابها يُولَّد اسم دخول متسلسل + بريد
            // اصطناعي .invalid + كلمة مرور مؤقتة (قاعدة 4 و 5).
            'email'    => 'nullable|email|max:120|unique:students,email,' . $this->id,
            'password' => 'nullable|string|min:6|max:64',
            'gender_id' => 'required',
            'nationalitie_id' => 'required',
            'blood_id' => 'required',
            'Date_Birth' => 'required|date|date_format:Y-m-d',
            'Grade_id' => 'required',
            'Classroom_id' => 'required',
            'section_id' => 'required',
            'parent_id' => 'required',
            'academic_year' => 'required',
        ];
    }
}
