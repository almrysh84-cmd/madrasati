<?php

namespace App\Http\Controllers\Excel;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportExcelRequest;
use App\Repository\ExcelRepositoryInterface;
use Illuminate\Http\Request;

/**
 * متحكم استيراد وتصدير Excel
 *
 * المطور: أحمد المريش
 * المشروع: madrasati - نظام إدارة المدارس
 */
class ExcelController extends Controller
{
    protected $excelRepository;

    public function __construct(ExcelRepositoryInterface $excelRepository)
    {
        $this->excelRepository = $excelRepository;
    }

    /**
     * صفحة الاستيراد والتصدير الرئيسية
     */
    public function index()
    {
        return $this->excelRepository->index();
    }

    /**
     * تنزيل قالب Excel فارغ (students/teachers/parents).
     */
    public function downloadTemplate($type)
    {
        $map = [
            'students' => 'students_template.xlsx',
            'teachers' => 'teachers_template.xlsx',
            'parents'  => 'parents_template.xlsx',
        ];
        $file = $map[$type] ?? null;
        if (!$file) { abort(404); }
        $path = public_path('templates/' . $file);
        if (!file_exists($path)) { abort(404, 'القالب غير موجود.'); }
        return response()->download($path, $file, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * استيراد الطلاب
     */
    public function importStudents(ImportExcelRequest $request)
    {
        return $this->excelRepository->importStudents($request);
    }

    /**
     * استيراد المعلمين
     */
    public function importTeachers(ImportExcelRequest $request)
    {
        return $this->excelRepository->importTeachers($request);
    }

    /**
     * استيراد أولياء الأمور
     */
    public function importParents(ImportExcelRequest $request)
    {
        return $this->excelRepository->importParents($request);
    }

    /**
     * استيراد المراحل الدراسية
     */
    public function importGrades(ImportExcelRequest $request)
    {
        return $this->excelRepository->importGrades($request);
    }

    /**
     * استيراد الحضور
     */
    public function importAttendance(ImportExcelRequest $request)
    {
        return $this->excelRepository->importAttendance($request);
    }

    /**
     * تصدير الطلاب
     */
    public function exportStudents()
    {
        return $this->excelRepository->exportStudents();
    }

    /**
     * تصدير المعلمين
     */
    public function exportTeachers()
    {
        return $this->excelRepository->exportTeachers();
    }

    /**
     * تصدير المراحل الدراسية
     */
    public function exportGrades()
    {
        return $this->excelRepository->exportGrades();
    }

    /**
     * تصدير الحضور
     */
    public function exportAttendance()
    {
        return $this->excelRepository->exportAttendance();
    }

    /**
     * تنزيل ملف الأخطاء
     */
    public function downloadErrors($filename)
    {
        return $this->excelRepository->downloadErrors($filename);
    }
}
