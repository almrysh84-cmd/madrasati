<div class="card shadow-sm" dir="rtl">
    <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <h5 class="mb-0 text-primary"><i class="fas fa-table"></i> جدول الحصص</h5>
        <div class="d-flex gap-2">
            <input wire:model.lazy="section_id" type="number" class="form-control form-control-sm" placeholder="رقم الشعبة">
            <input wire:model.lazy="academic_year" class="form-control form-control-sm" placeholder="2024/2025">
            <a href="{{ route('timetable.pdf', ['section_id' => $section_id, 'academic_year' => $academic_year]) }}" class="btn btn-outline-danger btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
        </div>
    </div>
    <div class="card-body">
        @if($conflicts)
        <div class="alert alert-warning small">
            <strong>تعارض محتمل:</strong>
            <ul class="mb-0">@foreach($conflicts as $c)<li>{{ $c['detail'] }}</li>@endforeach</ul>
        </div>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>الفترة</th>
                        @foreach($days as $d)<th>{{ ['saturday'=>'السبت','sunday'=>'الأحد','monday'=>'الإثنين','tuesday'=>'الثلاثاء','wednesday'=>'الأربعاء','thursday'=>'الخميس','friday'=>'الجمعة'][$d] }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                @foreach($periods as $p)
                <tr>
                    <td class="fw-bold small">{{ $p->name_ar ?: 'حصة '.$p->number }}<br><small class="text-muted">{{ $p->start_time }}</small></td>
                    @foreach($days as $d)
                    @php $slot = $grid[$d][$p->id] ?? null; @endphp
                    <td class="p-1" style="min-width:90px;cursor:pointer" wire:click="openCell('{{ $d }}', {{ $p->id }})">
                        @if($slot)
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
    </div>

    @if($showAssign)
    <div class="modal fade show d-block" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" wire:submit.prevent="saveSlot">
        <div class="modal-header"><h6 class="modal-title">إسناد حصة</h6><button type="button" class="btn-close" wire:click="$set('showAssign', false)"></button></div>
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
