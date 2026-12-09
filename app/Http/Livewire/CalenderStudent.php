<?php

namespace App\Http\Livewire;

use App\Models\Degree;
use App\Models\Event;
use App\Models\Homework;
use App\Models\online_class;
use App\Models\Quizze;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * تقويم الطالب: يجمع الأحداث المدرسية + واجبات الطالب + اختباراته + حصصه
 * في مصدر واحد، ويربط كل حدث بصفحته. كل ذلك مقيّد بصف الطالب (مرحلة + صف).
 */
class CalenderStudent extends Component
{
    public $events = '';

    private function baseEvent(string $title, $start, string $url, string $color): array
    {
        return [
            'title' => $title,
            'start' => is_object($start) ? $start->toDateTimeString() : (string) $start,
            'url' => $url,
            'backgroundColor' => $color,
            'borderColor' => $color,
            'textColor' => '#fff',
        ];
    }

    public function render()
    {
        $events = [];

        // 1) أحداث المدرسة العامة
        foreach (Event::select('id', 'title', 'start')->get() as $ev) {
            $events[] = $this->baseEvent($ev->title, $ev->start, '#', '#6c757d');
        }

        $student = Auth::guard('student')->user();
        if ($student) {
            $gradeId = $student->Grade_id;
            $classroomId = $student->Classroom_id;

            // 2) واجبات الطالب (موعد التسليم)
            foreach (Homework::where('grade_id', $gradeId)->where('classroom_id', $classroomId)
                         ->whereNotNull('due_date')->get() as $hw) {
                $events[] = $this->baseEvent(
                    '📘 ' . $hw->getTranslation('title', 'ar'),
                    $hw->due_date,
                    url('/en/my_homework/' . $hw->id),
                    '#ffc107'
                );
            }

            // 3) اختبارات الطالب (تاريخ الإتاحة)
            $takenIds = Degree::where('student_id', $student->id)->pluck('quizze_id')->unique();
            foreach (Quizze::whereHas('subject', fn($q) => $q->where('grade_id', $gradeId)->where('classroom_id', $classroomId))
                         ->whereNotIn('id', $takenIds)->whereNotNull('available_to')->get() as $qz) {
                $events[] = $this->baseEvent(
                    '📝 ' . $qz->getTranslation('name', 'ar'),
                    $qz->available_to,
                    route('student.take_quiz', $qz->id),
                    '#17a2b8'
                );
            }

            // 4) حصص/دروس الطالب الإلكترونية
            foreach (online_class::where('Grade_id', $gradeId)->where('Classroom_id', $classroomId)
                         ->whereNotNull('start_at')->get() as $oc) {
                $events[] = $this->baseEvent(
                    '🎥 ' . $oc->topic,
                    $oc->start_at,
                    $oc->join_url ?: '#',
                    '#3b5bdb'
                );
            }
        }

        $this->events = json_encode(array_values($events));
        return view('livewire.calender-student');
    }
}
