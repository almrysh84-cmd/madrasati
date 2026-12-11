<div class="card shadow-sm" dir="rtl">
    <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <h5 class="mb-0 text-primary"><i class="fas fa-calendar-plus"></i> إضافة جدول حصص مدرسي — لكل صف جدوله الخاص</h5>
        <div class="d-flex gap-2 align-items-center">
            <input wire:model.lazy="academic_year" class="form-control form-control-sm" style="width:130px" placeholder="2025/2026">
            <a href="{{ route('timetable.pdf', ['section_id' => $section_id, 'academic_year' => $academic_year]) }}" class="btn btn-outline-danger btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
            <button wire:click="notifyAll" class="btn btn-success btn-sm" title="إشعار جميع الطلاب والمعلمين بهذا الجدول"><i class="fas fa-bullhorn"></i> نشر وإشعار الجميع</button>
        </div>
    </div>
    <div class="card-body">
        {{-- اختيار المرحلة → الصف → الشعبة --}}
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <label class="form-label small fw-bold">المرحلة</label>
                <select wire:model="grade_id" class="form-select form-select-sm">
                    <option value="">— اختر المرحلة —</option>
                    @foreach($grades as $g)<option value="{{ $g->id }}">{{ $g->getTranslation('Name','ar') }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">الصف</label>
                <select wire:model="classroom_id" class="form-select form-select-sm" @if(!$grade_id) disabled @endif>
                    <option value="">— اختر الصف —</option>
                    @foreach($classrooms as $c)<option value="{{ $c->id }}">{{ $c->getTranslation('Name_Class','ar') }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">الشعبة</label>
                <select wire:model="section_id" class="form-select form-select-sm" @if(!$classroom_id) disabled @endif>
                    <option value="">— اختر الشعبة —</option>
                    @foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->getTranslation('Name_Section','ar') }}</option>@endforeach
                </select>
            </div>
        </div>

        @if(!$section_id)
        <div class="alert alert-info small mb-0">اختر المرحلة ثم الصف ثم الشعبة لعرض الجدول وتعديله.</div>
        @endif

        @if($conflicts)
        <div class="alert alert-warning small">
            <strong>تعارض محتمل:</strong>
            <ul class="mb-0">@foreach($conflicts as $c)<li>{{ $c['detail'] }}</li>@endforeach</ul>
        </div>
        @endif

        @if($section_id && $periods->isEmpty())
        <div class="alert alert-secondary small mb-0">
            <i class="fas fa-triangle-exclamation"></i>
            لم تُعرَّف فترات الحصص لهذه المدرسة بعد — يجب إضافة الفترات أولاً (الحصة الأولى…السادسة + الاستراحة).
        </div>
        @endif

        @if($section_id)
        <div class="alert alert-light border small mb-2">
            <i class="fas fa-info-circle text-primary"></i>
            اليوم الدراسي: الأحد → الأربعاء (6 حصص) — الخميس (5 حصص فقط) — الجمعة والسبت إجازة.
            عند كل إضافة أو تعديل يصل إشعار تلقائياً لطلاب الشعبة ومعلميها.
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>الفترة</th>
                        @foreach($days as $d)<th>{{ $d }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                @foreach($periods as $p)
                <tr>
                    <td class="fw-bold small">{{ $p->name_ar ?: 'حصة '.$p->number }}<br><small class="text-muted">{{ $p->start_time }}</small></td>
                    @foreach($days as $d)
                    @php
                        $slot = $grid[$d][$p->id] ?? null;
                        $isBreak = (bool) $p->is_break;
                        $blocked = !$isBreak && $p->number > ($maxTeachingByDay[$d] ?? 99);
                    @endphp
                    <td class="p-1" style="min-width:90px;{{ $blocked || $isBreak ? 'cursor:not-allowed;background:#f8f9fa;' : 'cursor:pointer' }}"
                        @if(!$blocked && !$isBreak) wire:click="openCell('{{ $d }}', {{ $p->id }})" @endif>
                        @if($isBreak)
                            <span class="badge bg-warning text-dark">استراحة</span>
                        @elseif($blocked)
                            <span class="text-muted small" title="الخميس 5 حصص فقط">—</span>
                        @elseif($slot)
                            <div class="badge bg-primary text-wrap w-100">
                                {{ $slot->subject?->Name ?? 'مادة' }}<br>
                                <small>{{ $slot->teacher?->Name ?? '' }}</small>
                            </div>
                            <button class="btn btn-sm btn-link text-danger p-0" wire:click.prevent="removeSlot({{ $slot->id }})" title="حذف"><i class="fas fa-times"></i></button>
                        @else
                            <span class="text-muted small">+</span>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    @if($showAssign)
    <div class="modal fade show d-block" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" wire:submit.prevent="saveSlot">
        <div class="modal-header"><h6 class="modal-title">إسناد حصة — {{ $assign_day }}</h6><button type="button" class="btn-close" wire:click="$set('showAssign', false)"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label small">المادة *</label>
                <select wire:model="subject_id" wire:change="checkNow" class="form-select form-select-sm">
                    <option value="">— اختر —</option>
                    @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->Name }}</option>@endforeach
                </select></div>
            <div class="mb-2"><label class="form-label small">المعلم *</label>
                <select wire:model="teacher_id" wire:change="checkNow" class="form-select form-select-sm">
                    <option value="">— اختر —</option>
                    @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->Name }}</option>@endforeach
                </select></div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label small">القاعة</label><input wire:model="room" class="form-control form-control-sm"></div>
                <div class="col-6"><label class="form-label small">مدة الحصة</label>
                    <select wire:model="double_length" class="form-select form-select-sm"><option value="1">عادية</option><option value="2">مزدوجة</option></select></div>
            </div>
            @if($conflicts)<div class="alert alert-warning small mt-2"><ul class="mb-0">@foreach($conflicts as $c)<li>{{ $c['detail'] }}</li>@endforeach</ul></div>@endif
        </div>
        <div class="modal-footer"><button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-check"></i> إسناد</button></div>
    </div></div></div>
    @endif
</div>
