@extends('layouts.master')
@section('css')
    @toastr_css
@section('title')
    تفاصيل الواجب {{$homework->title}}
@stop
@endsection
@section('page-header')
    <!-- breadcrumb -->
@section('PageTitle')
    تفاصيل الواجب : <span class="text-danger">{{$homework->title}}</span>
@stop
<!-- breadcrumb -->
@endsection
@section('content')
    <!-- row -->
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">

                    @if(session()->has('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>{{ session()->get('error') }}</strong>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <!-- تفاصيل الواجب -->
                    <div class="col-xs-12">
                        <div class="col-md-12">
                            <br>
                            <table class="table table-bordered">
                                <tr>
                                    <th class="alert-success" style="width: 20%">عنوان الواجب</th>
                                    <td>{{$homework->title}}</td>
                                </tr>
                                <tr>
                                    <th class="alert-success">الوصف</th>
                                    <td>{{$homework->description}}</td>
                                </tr>
                                <tr>
                                    <th class="alert-success">النوع</th>
                                    <td>
                                        @if($homework->type == 'file')
                                            <span class="badge badge-primary">ملف</span>
                                        @elseif($homework->type == 'image')
                                            <span class="badge badge-info">صورة</span>
                                        @elseif($homework->type == 'question')
                                            <span class="badge badge-warning">أسئلة</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="alert-success">المادة</th>
                                    <td>{{$homework->subject->name}}</td>
                                </tr>
                                <tr>
                                    <th class="alert-success">المرحلة / الصف / القسم</th>
                                    <td>{{$homework->grade ? $homework->grade->Name : "-"}} / {{$homework->classroom ? $homework->classroom->Name_Class : "-"}} / {{$homework->section ? $homework->section->Name_Section : "-"}}</td>
                                </tr>
                                <tr>
                                    <th class="alert-success">تاريخ التسليم</th>
                                    <td>{{$homework->due_date}}</td>
                                </tr>
                                <tr>
                                    <th class="alert-success">الدرجة</th>
                                    <td>{{$homework->score}}</td>
                                </tr>
                                @if($homework->file_name)
                                <tr>
                                    <th class="alert-success">الملف المرفق</th>
                                    <td>
                                        <a href="{{route('homework.download',$homework->file_name)}}" class="btn btn-success btn-sm">
                                            <i class="fa fa-download"></i> {{$homework->file_name}}
                                        </a>
                                    </td>
                                </tr>
                                @endif
                            </table>
                            <a href="{{route('homework.index')}}" class="btn btn-secondary btn-sm">رجوع للقائمة</a>
                        </div>
                    </div>

                    <!-- قائمة الأسئلة (للنوع question فقط) -->
                    @if($homework->type == 'question')
                    <hr>
                    <div class="col-xs-12">
                        <div class="col-md-12">
                            <h4>قائمة الأسئلة <span class="badge badge-warning">{{ $questions->count() }}</span></h4><br>
                            <div class="table-responsive">
                                <table id="datatable" class="table table-hover table-sm table-bordered p-0" data-page-length="50" style="text-align: center">
                                    <thead>
                                    <tr>
                                        <th class="alert-success">#</th>
                                        <th class="alert-success">السؤال</th>
                                        <th class="alert-success">الخيارات</th>
                                        <th class="alert-success">الإجابة الصحيحة</th>
                                        <th class="alert-success">النوع</th>
                                        <th class="alert-success">الدرجة</th>
                                        <th class="alert-success">العمليات</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($questions as $question)
                                        @php
                                            $typeLabels = ['mcq_single'=>'اختيار من متعدد','true_false'=>'صح / خطأ','essay'=>'مقالي'];
                                            $typeBadges = ['mcq_single'=>'primary','true_false'=>'info','essay'=>'secondary'];
                                        @endphp
                                        <tr>
                                            <td>{{ $loop->iteration}}</td>
                                            <td style="text-align:right">{{$question->title}}</td>
                                            <td style="text-align:right">
                                                @if(in_array($question->question_type,['mcq_single','true_false'],true))
                                                    @foreach($question->options_array as $opt)
                                                        @php $isCorrect = in_array(trim((string)$opt), array_map('trim', $question->correct_array), true); @endphp
                                                        <span class="badge {{ $isCorrect ? 'badge-success' : 'badge-light' }}" style="margin:2px; border:1px solid #ccc">
                                                            {{ $opt }}
                                                        </span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td style="text-align:right">
                                                @if(in_array($question->question_type,['mcq_single','true_false'],true))
                                                    <span class="text-success"><strong>{{ $question->correct_array[0] ?? '-' }}</strong></span>
                                                @else
                                                    <span class="text-muted">يقيّمها المعلم يدوياً</span>
                                                @endif
                                            </td>
                                            <td><span class="badge badge-{{ $typeBadges[$question->question_type] ?? 'secondary' }}">{{ $typeLabels[$question->question_type] ?? $question->question_type }}</span></td>
                                            <td>{{$question->score}}</td>
                                            <td>
                                                <a href="{{route('homework.question.destroy',$question->id)}}" class="btn btn-danger btn-sm" title="حذف السؤال" onclick="return confirm('هل أنت متأكد من حذف هذا السؤال؟')">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="alert-danger">لا توجد أسئلة حاليا — أضف أول سؤال بالأسفل</td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- نموذج إضافة سؤال جديد (تفاعلي) -->
                            <hr>
                            <h4><i class="fas fa-plus-circle"></i> إضافة سؤال جديد</h4><br>
                            <form id="question_form" action="{{route('homework.question.store')}}" method="post" autocomplete="off">
                                @csrf
                                <input type="hidden" name="homework_id" value="{{$homework->id}}">
                                <input type="hidden" name="answers" id="f_answers" value="">
                                <input type="hidden" name="right_answer" id="f_right_answer" value="">

                                <div class="form-row">
                                    <div class="col-md-8">
                                        <label for="title">نص السؤال <span style="color:red">*</span></label>
                                        <input type="text" name="title" id="f_title" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="question_type">نوع السؤال</label>
                                        <select class="custom-select" name="question_type" id="question_type" onchange="toggleQuestionFields()">
                                            <option value="mcq_single">اختيار من متعدد</option>
                                            <option value="true_false">صح / خطأ</option>
                                            <option value="essay">مقالي</option>
                                        </select>
                                    </div>
                                </div>
                                <br>

                                {{-- حقل الخيارات الديناميكي (mcq) --}}
                                <div id="options_row">
                                    <label>الخيارات <span style="color:red;font-size:smaller">*</span> — انقر على الدائرة بجانب الخيار الصحيح لتحديده:</label>
                                    <div id="options_list"></div>
                                    <button type="button" class="btn btn-outline-success btn-sm mt-2" id="add_option_btn">
                                        <i class="fas fa-plus"></i> إضافة خيار
                                    </button>
                                </div>
                                <br>

                                {{-- صح/خطأ --}}
                                <div class="form-row" id="tf_row" style="display:none">
                                    <div class="col">
                                        <label>الإجابة الصحيحة:</label><br>
                                        <div class="btn-group" role="group">
                                            <label class="btn btn-outline-success"><input type="radio" name="tf_correct" value="صح" class="d-none"> صح</label>
                                            <label class="btn btn-outline-danger"><input type="radio" name="tf_correct" value="خطأ" class="d-none"> خطأ</label>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <label for="score">درجة السؤال</label>
                                        <input type="number" name="score" id="f_score" class="form-control" value="5" min="0" step="0.5">
                                    </div>
                                </div>

                                {{-- الدرجة للمقالي --}}
                                <div class="form-row" id="essay_row" style="display:none">
                                    <div class="col-md-4">
                                        <label for="score">درجة السؤال</label>
                                        <input type="number" name="score" id="f_score_essay" class="form-control" value="5" min="0" step="0.5">
                                    </div>
                                    <div class="col-md-8">
                                        <div class="alert alert-info mb-0" style="font-size:smaller">
                                            <i class="fas fa-info-circle"></i> السؤال المقالي لا يُصحَّح آلياً — ستقيّمه يدوياً من شاشة «التسليمات».
                                        </div>
                                    </div>
                                </div>

                                <br>
                                <button class="btn btn-success btn-lg" type="submit">
                                    <i class="fas fa-save"></i> حفظ السؤال
                                </button>
                            </form>
                            <script>
                            (function () {
                                var typeSel = document.getElementById('question_type');
                                var optionsRow = document.getElementById('options_row');
                                var tfRow = document.getElementById('tf_row');
                                var essayRow = document.getElementById('essay_row');
                                var list = document.getElementById('options_list');
                                var addBtn = document.getElementById('add_option_btn');
                                var optIdx = 0;

                                function esc(s){ var d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

                                function addOption(value) {
                                    var i = optIdx++;
                                    var row = document.createElement('div');
                                    row.className = 'input-group mb-2 qopt';
                                    row.innerHTML =
                                        '<div class="input-group-prepend">'+
                                          '<span class="input-group-text" style="cursor:pointer;background:#fff" title="تحديد كإجابة صحيحة">'+
                                            '<input type="radio" name="correct_option" class="correct_radio">'+
                                          '</span>'+
                                        '</div>'+
                                        '<input type="text" class="form-control opt_text" placeholder="نص الخيار ' + (i+1) + '" value="' + esc(value||'') + '">'+
                                        '<div class="input-group-append">'+
                                          '<button type="button" class="btn btn-outline-danger remove_opt"><i class="fas fa-times"></i></button>'+
                                        '</div>';
                                    list.appendChild(row);
                                    // تمييز المحدد
                                    var radio = row.querySelector('.correct_radio');
                                    radio.addEventListener('change', function () {
                                        document.querySelectorAll('.correct_radio').forEach(function (r) {
                                            var span = r.closest('.input-group-text');
                                            span.style.background = r.checked ? '#28a745' : '#fff';
                                            span.style.color = r.checked ? '#fff' : '#000';
                                        });
                                    });
                                    row.querySelector('.remove_opt').addEventListener('click', function () {
                                        row.remove();
                                    });
                                }

                                addBtn.addEventListener('click', function(){ addOption(''); });

                                window.toggleQuestionFields = function () {
                                    var t = typeSel.value;
                                    if (t === 'essay') {
                                        optionsRow.style.display = 'none';
                                        tfRow.style.display = 'none';
                                        essayRow.style.display = 'flex';
                                    } else if (t === 'true_false') {
                                        optionsRow.style.display = 'none';
                                        tfRow.style.display = 'flex';
                                        essayRow.style.display = 'none';
                                    } else {
                                        optionsRow.style.display = '';
                                        tfRow.style.display = 'none';
                                        essayRow.style.display = 'none';
                                        if (list.children.length === 0) { addOption(''); addOption(''); }
                                    }
                                };

                                // قبل الإرسال: نحوّل الخيارات الديناميكية إلى حقول مخفية يفهمها الخادم
                                document.getElementById('question_form').addEventListener('submit', function (e) {
                                    var t = typeSel.value;
                                    if (t === 'mcq_single') {
                                        var opts = [];
                                        var correct = '';
                                        list.querySelectorAll('.qopt').forEach(function (row) {
                                            var txt = row.querySelector('.opt_text').value.trim();
                                            if (txt !== '') {
                                                opts.push(txt);
                                                if (row.querySelector('.correct_radio').checked) correct = txt;
                                            }
                                        });
                                        if (opts.length < 2) {
                                            alert('أضف خيارين على الأقل.');
                                            e.preventDefault(); return;
                                        }
                                        if (correct === '') {
                                            alert('حدّد الخيار الصحيح بالنقر على الدائرة بجانبه.');
                                            e.preventDefault(); return;
                                        }
                                        document.getElementById('f_answers').value = opts.join('\n');
                                        document.getElementById('f_right_answer').value = correct;
                                    } else if (t === 'true_false') {
                                        var tf = document.querySelector('input[name="tf_correct"]:checked');
                                        if (!tf) { alert('حدد الإجابة الصحيحة (صح / خطأ).'); e.preventDefault(); return; }
                                        document.getElementById('f_right_answer').value = tf.value;
                                        document.getElementById('f_answers').value = 'صح\nخطأ';
                                    }
                                });

                                toggleQuestionFields();
                            })();
                            </script>
                        </div>
                    </div>
                    @endif

                    {{-- رابط لعرض تسليمات الطلاب --}}
                    <hr>
                    <a href="{{ route('homework.submissions', $homework->id) }}" class="btn btn-info btn-sm">
                        <i class="fas fa-inbox"></i> عرض تسليمات الطلاب
                    </a>

                </div>
            </div>
        </div>
    </div>
    <!-- row closed -->
@endsection
@section('js')
    @toastr_js
    @toastr_render
@endsection
