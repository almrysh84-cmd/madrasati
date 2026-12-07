{{--
  Cascade selects: الصف (Grade) ← الفصل (Classroom) ← القسم (Section).

  يُضمَّن داخل @section('js') في أي نموذج يحتوي عناصر:
    <select name="Grade_id">, <select name="Classroom_id">, <select name="section_id">

  يعتمد على راوتات AJAX:
    Get_classrooms/{grade_id}  → AjaxController@getClassrooms
    Get_Sections/{classroom_id} → AjaxController@Get_Sections

  - نماذج الإضافة: يكتفي بربط أحداث change.
  - نماذج التعديل: لو الصف له قيمة مبدئية (selected) يجلب الفصول/الأقسام
    ويُعيد تحديد القيمة المحفوظة من data-initial-class / data-initial-section
    (تُضبط على عنصري Classroom_id/section_id في قالب التعديل).
--}}
<script>
$(function () {
    var $grade = $('select[name="Grade_id"]');
    var $class = $('select[name="Classroom_id"]');
    var $sect  = $('select[name="section_id"]');
    if (!$grade.length) return;

    var ph        = "{{ trans('Parent_trans.Choose') ?? 'اختر' }}";
    var urlClass  = "{{ URL::to('Get_classrooms') }}";
    var urlSect   = "{{ URL::to('Get_Sections') }}";

    function fill($el, data, keep) {
        $el.empty().append('<option value="" selected disabled>' + ph + '...</option>');
        $.each(data, function (k, v) {
            $el.append('<option value="' + k + '"' + (String(k) === String(keep) ? ' selected' : '') + '>' + v + '</option>');
        });
    }

    function loadSections(classId, keep) {
        if (!$sect.length) return;                       // نموذج بلا قسم (مثل الرسوم)
        if (!classId || classId === '?') {
            $sect.empty().append('<option value="" selected disabled>' + ph + '...</option>');
            return;
        }
        $.getJSON(urlSect + '/' + classId, function (d) { fill($sect, d, keep); });
    }

    function loadClassrooms(gradeId, keepClass, keepSect) {
        if (!gradeId) return;
        $.getJSON(urlClass + '/' + gradeId, function (d) {
            fill($class, d, keepClass);
            // بعد ملء الفصول، إن كان هناك فصل محفوظ نُحمّل أقسامه ونُعيد تحديدها.
            var sel = $class.find('option:selected').val();
            loadSections(sel || keepClass, keepSect);
        });
    }

    $grade.on('change', function () { loadClassrooms($(this).val(), null, null); });
    $class.on('change', function () { loadSections($(this).val(), null); });

    // نماذج التعديل: املأ الفصول/الأقسام للقيمة المبدئية المحددة.
    var initGrade = $grade.find('option:selected').val();
    if (initGrade) {
        // القيمة المحفوظة: من data-initial إن وُجد، وإلا من <option selected> المُعادة من الخادم.
        var initClass = $class.data('initial') || $class.find('option:selected').val() || null;
        var initSect  = $sect.length ? ($sect.data('initial') || $sect.find('option:selected').val() || null) : null;
        loadClassrooms(initGrade, initClass, initSect);
    }
});
</script>
