{{-- بطاقة إعدادات الاختبار المتقدمة — مشتركة بين create/edit --}}
@php $v = isset($quizz) ? $quizz : null; @endphp
<div class="card mt-3 mb-3" style="border:1px solid #e2e8f0; border-radius:14px">
    <div class="card-header bg-light d-flex justify-content-between align-items-center"
         data-toggle="collapse" data-target="#examSettings" role="button" style="cursor:pointer">
        <span style="font-weight:700"><i class="fas fa-cog text-primary"></i> إعدادات الاختبار المتقدمة</span>
        <i class="fas fa-chevron-down"></i>
    </div>
    <div class="collapse{{ $v && ($v->access_code || $v->max_attempts || $v->hide_timer || !$v->allow_back) ? ' show' : '' }}" id="examSettings">
        <div class="card-body">

            <div class="form-row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label style="font-weight:700"><i class="fas fa-stopwatch text-primary"></i> نوع التوقيت:</label>
                        <select class="custom-select mr-sm-2" name="timer_type">
                            <option value="per_question" {{ !$v || $v->timer_type === 'per_question' ? 'selected' : '' }}>مؤقّت لكل سؤال</option>
                            <option value="total" {{ $v && $v->timer_type === 'total' ? 'selected' : '' }}>مؤقّت عام للاختبار</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-half text-info"></i> مدة الاختبار بالدقائق (للمؤقّت العام):</label>
                        <input type="number" name="duration_minutes" class="form-control" min="1" max="600"
                               value="{{ $v && $v->duration_minutes ? $v->duration_minutes : '' }}"
                               placeholder="مثال: 30">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label><i class="fas fa-redo text-warning"></i> حد المحاولات:</label>
                        <input type="number" name="max_attempts" class="form-control" min="1" max="20"
                               value="{{ $v && $v->max_attempts ? $v->max_attempts : '' }}"
                               placeholder="فارغ = بلا حد (مثال: 3)">
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label><i class="fas fa-key text-danger"></i> رمز الوصول (Access Code):</label>
                        <input type="text" name="access_code" class="form-control" maxlength="20"
                               value="{{ $v ? $v->access_code : '' }}" placeholder="فارغ = عام (مثال: 8G2GMJ)">
                        <small class="text-muted">عند ضبطه لن يستطيع الطالب البدء إلا بإدخال الرمز.</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label><i class="fas fa-random text-success"></i> سحب عشوائي من البنك:</label>
                        <input type="number" name="random_count" class="form-control" min="1" max="500"
                               value="{{ $v && $v->random_count ? $v->random_count : '' }}"
                               placeholder="فارغ = كل الأسئلة (مثال: 10)">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label><i class="fas fa-eye text-primary"></i> عرض الإجابات الصحيحة:</label>
                        <select class="custom-select mr-sm-2" name="show_answers">
                            <option value="immediately" {{ !$v || $v->show_answers === 'immediately' ? 'selected' : '' }}>فوراً بعد التسليم</option>
                            <option value="after_teacher" {{ $v && $v->show_answers === 'after_teacher' ? 'selected' : '' }}>بعد سماح المعلم</option>
                            <option value="never" {{ $v && $v->show_answers === 'never' ? 'selected' : '' }}>إخفاء تماماً</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label><i class="fas fa-exclamation-triangle text-danger"></i> تسليم تلقائي عند الخروج من الشاشة:</label>
                        <input type="number" name="auto_submit_exits" class="form-control" min="1" max="50"
                               value="{{ $v && $v->auto_submit_exits ? $v->auto_submit_exits : '' }}"
                               placeholder="فارغ = معطّل (مثال: 3)">
                        <small class="text-muted">إذا غادر الطالب التبويب/الشاشة هذا العدد من المرات يُسلَّم تلقائياً (يتطلب تفعيل تتبع النزاهة).</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label><i class="fas fa-clipboard-list text-info"></i> تعليمات الاختبار (تظهر في شاشة التمهيد):</label>
                        <textarea name="instructions" class="form-control" rows="2"
                                  placeholder="مثال: اقرأ كل سؤال بتمعّن، وثبت إجاباتك قبل الانتقال...">{{ $v ? $v->instructions : '' }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="col-md-3 col-6">
                    <label class="d-block" style="cursor:pointer">
                        <input type="checkbox" name="hide_timer" {{ $v && $v->hide_timer ? 'checked' : '' }}>
                        إخفاء المؤقّت عن الطالب
                    </label>
                </div>
                <div class="col-md-3 col-6">
                    <label class="d-block" style="cursor:pointer">
                        <input type="checkbox" name="hide_progress" {{ $v && $v->hide_progress ? 'checked' : '' }}>
                        إخفاء شريط التقدّم
                    </label>
                </div>
                <div class="col-md-2 col-6">
                    <label class="d-block" style="cursor:pointer">
                        <input type="checkbox" name="allow_back" {{ !$v || $v->allow_back ? 'checked' : '' }}>
                        السماح بالرجوع
                    </label>
                </div>
                <div class="col-md-2 col-6">
                    <label class="d-block" style="cursor:pointer">
                        <input type="checkbox" name="shuffle_questions" {{ $v && $v->shuffle_questions ? 'checked' : '' }}>
                        خلط الأسئلة
                    </label>
                </div>
                <div class="col-md-2 col-6">
                    <label class="d-block" style="cursor:pointer">
                        <input type="checkbox" name="shuffle_options" {{ $v && $v->shuffle_options ? 'checked' : '' }}>
                        خلط الخيارات
                    </label>
                </div>
            </div>

            <div class="form-row mt-1">
                <div class="col-md-6 col-12">
                    <label class="d-block" style="cursor:pointer">
                        <input type="checkbox" name="anti_cheat" {{ !$v || $v->anti_cheat ? 'checked' : '' }}>
                        تفعيل تتبع النزاهة (تسجيل أحداث الخروج من الشاشة)
                    </label>
                </div>
                <div class="col-md-6 col-12">
                    <label class="d-block" style="cursor:pointer">
                        <input type="checkbox" name="camera_enabled" {{ $v && $v->camera_enabled ? 'checked' : '' }}>
                        طلب الكاميرا من الطالب (اختياري — بموافقة صريحة وسياسة خصوصية، تُسجَّل الموافقة فقط)
                    </label>
                </div>
            </div>

        </div>
    </div>
</div>
