<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Section;
use Illuminate\Http\Request;

class AjaxController extends Controller
{
    /**
     * صفوف مرحلة معيّنة (اسم مترجم، لا JSON خام).
     * pluck على عمود Spatie translatable كان يُرجع JSON الخام
     * فكانت القوائم المنسدلة تظهر فارغة/مشوّهة في كل الأدوار.
     */
    public function getClassrooms($id)
    {
        $locale = app()->getLocale();
        return Classroom::where('Grade_id', $id)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(function ($c) use ($locale) {
                return [$c->id => $c->getTranslation('Name_Class', $locale)];
            });
    }

    /**
     * أقسام صف معيّن (اسم مترجم، لا JSON خام).
     */
    public function Get_Sections($id)
    {
        $locale = app()->getLocale();
        return Section::where('Class_id', $id)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(function ($s) use ($locale) {
                return [$s->id => $s->getTranslation('Name_Section', $locale)];
            });
    }
}

