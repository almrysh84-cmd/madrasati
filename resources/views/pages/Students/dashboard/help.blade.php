@extends('layouts.master')

@section('css')
    @toastr_css
    <link href="{{ URL::asset('assets/css/student-ui.css') }}" rel="stylesheet">
    @section('title')
        المساعدة
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        المساعدة
    @stop
@endsection

@section('content')
<div class="student-scope" style="font-family:'Cairo',sans-serif">
    <div class="stu-card">
        <h4 class="stu-section-title"><i class="fas fa-question-circle"></i> دليل الاستخدام السريع</h4>
        <p class="text-muted">تعلّم كيف تفتح درسك، تسلّم واجبك، وتراجع درجتك وملاحظات معلمك في خطوات قليلة.</p>

        <div class="stu-help-list">
            <div class="stu-help-item">
                <div class="stu-help-num">1</div>
                <div>
                    <h6><i class="fas fa-home"></i> معرفة مهام اليوم</h6>
                    <p>من <a href="{{ route('dashboard.Students') }}">الرئيسية</a> ترى واجباتك واختباراتك القادمة مرتّبة حسب الأقرب موعداً، والحصة القادمة. اضغط زر «ابدأ» أو «أكمل» بجانب أي مهمة للانتقال إليها مباشرة.</p>
                </div>
            </div>

            <div class="stu-help-item">
                <div class="stu-help-num">2</div>
                <div>
                    <h6><i class="fas fa-book-reader"></i> فتح مادة ودرس</h6>
                    <p>اضغط «موادي» من القائمة الجانبية، اختر المادة، ثم تبويب «الدروس». تظهر حصصك الإلكترونية مع وقتها وزر «انضمام» للدخول. كما تجد ملفات المادة في تبويب «الملفات» لتنزيلها.</p>
                    <a href="{{ route('student.subjects.index') }}" class="stu-btn stu-btn-link">اذهب إلى موادي <i class="fas fa-arrow-left"></i></a>
                </div>
            </div>

            <div class="stu-help-item">
                <div class="stu-help-num">3</div>
                <div>
                    <h6><i class="fas fa-tasks"></i> تسليم واجب</h6>
                    <p>افتح الواجب من «واجباتي» أو من بطاقته في الرئيسية. إن كان أسئلة تفاعلية، أجب سؤالاً سؤالاً ثم راجع إجاباتك في شاشة المراجعة قبل الضغط على «تأكيد التسليم». إن كان ملفاً، نزّل ملف الواجب، أجب عليه، ثم ارفع صورة/ملف إجابتك.</p>
                    <a href="{{ route('student.homework.index') }}" class="stu-btn stu-btn-link">اذهب إلى واجباتي <i class="fas fa-arrow-left"></i></a>
                </div>
            </div>

            <div class="stu-help-item">
                <div class="stu-help-num">4</div>
                <div>
                    <h6><i class="fas fa-award"></i> مراجعة الدرجات والملاحظات</h6>
                    <p>في صفحة «درجاتي» تجد كل درجات اختباراتك وتسليمات واجباتك مرتّبة بالتاريخ، مع ملاحظة المعلم بجانب كل تقييم. الدرجة «منشورة» معتمدة، و«أُعيدت للمراجعة» لم تُعتمد بعد.</p>
                    <a href="{{ route('student.grades') }}" class="stu-btn stu-btn-link">اذهب إلى درجاتي <i class="fas fa-arrow-left"></i></a>
                </div>
            </div>

            <div class="stu-help-item">
                <div class="stu-help-num">5</div>
                <div>
                    <h6><i class="fas fa-pen-alt"></i> أداء اختبار</h6>
                    <p>من «اختباراتي» أو من المادة، اضغط «أداء الاختبار» على اختبار متاح. أجب الأسئلة واضغط «تسليم»؛ تظهر درجتك فوراً للأسئلة الموضوعية.</p>
                    <a href="{{ route('student_exams.index') }}" class="stu-btn stu-btn-link">اذهب إلى اختباراتي <i class="fas fa-arrow-left"></i></a>
                </div>
            </div>

            <div class="stu-help-item">
                <div class="stu-help-num">6</div>
                <div>
                    <h6><i class="fas fa-calendar-alt"></i> التقويم</h6>
                    <p>التقويم في الرئيسية يجمع واجباتك واختباراتك وحصصك. اضغط أي حدث للانتقال إلى صفحته.</p>
                    <a href="{{ route('dashboard.Students') }}" class="stu-btn stu-btn-link">افتح الرئيسية <i class="fas fa-arrow-left"></i></a>
                </div>
            </div>
        </div>

        <hr>
        <h6><i class="fas fa-headset"></i> تحتاج مساعدة أخرى؟</h6>
        <p class="mb-0 text-muted">
            للاستفسارات الخاصة بمادة معيّنة، افتح المادة واضغط «مراسلة المعلم». ولالإعلانات المدرسة، زُر <a href="{{ route('student.announcements') }}">لوحة الإعلانات</a>.
        </p>
    </div>
</div>
@endsection

@section('js')
    @toastr_js
    @toastr_render
@endsection
