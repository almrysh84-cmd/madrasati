<div class="card shadow-sm" dir="rtl">
    <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <h5 class="mb-0 text-primary"><i class="fas fa-money-bill-wave"></i> أنواع الرسوم</h5>
        <div class="d-flex gap-2 flex-wrap">
            <input type="text" wire:model.debounce.300ms="search" class="form-control form-control-sm"
                   placeholder="بحث فوري بالاسم أو الكود..." style="min-width:180px">
            <button class="btn btn-primary btn-sm" wire:click.prevent="$set('showForm', true)">
                <i class="fas fa-plus"></i> نوع جديد
            </button>
        </div>
    </div>

    <div class="card-body">
        @if($showForm)
        <div class="card bg-light mb-3">
            <div class="card-body">
                <form wire:submit.prevent="save">
                    <div class="row g-2">
                        <div class="col-md-4"><label class="form-label small">الاسم (عربي) *</label>
                            <input wire:model="name_ar" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small">الاسم (إنجليزي)</label>
                            <input wire:model="name_en" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small">الكود *</label>
                            <input wire:model="code" class="form-control form-control-sm" placeholder="tuition, bus..."></div>
                        <div class="col-md-3"><label class="form-label small">التكرار</label>
                            <select wire:model="frequency" class="form-select form-select-sm">
                                <option value="one_time">مرة واحدة</option>
                                <option value="monthly">شهري</option>
                                <option value="termly">فصلي</option>
                                <option value="yearly">سنوي</option>
                            </select></div>
                        <div class="col-md-3"><label class="form-label small">المبلغ (YER)</label>
                            <input wire:model="amount" type="number" step="0.01" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><label class="form-label small">المرحلة</label>
                            <input wire:model="Grade_id" type="number" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><label class="form-label small">الفصل</label>
                            <input wire:model="Classroom_id" type="number" class="form-control form-control-sm"></div>
                    </div>
                    <div class="mt-2 d-flex gap-2">
                        <div class="form-check"><input wire:model="is_active" type="checkbox" class="form-check-input" id="act"><label class="form-check-label small" for="act">مفعّل</label></div>
                        <div class="form-check"><input wire:model="auto_generate" type="checkbox" class="form-check-input" id="ag"><label class="form-check-label small" for="ag">توليد تلقائي شهري</label></div>
                        <button class="btn btn-success btn-sm ms-auto" type="submit"><i class="fas fa-save"></i> حفظ</button>
                        <button class="btn btn-secondary btn-sm" wire:click="resetForm" type="button">إلغاء</button>
                    </div>
                    @error('name_ar')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </form>
            </div>
        </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>الاسم</th><th>الكود</th><th>التكرار</th><th>المبلغ</th><th>الحالة</th><th class="text-end">إجراءات</th></tr>
                </thead>
                <tbody>
                @forelse($types as $t)
                    <tr>
                        <td>{{ $t->name_ar }}</td>
                        <td><code>{{ $t->code }}</code></td>
                        <td>{{ ['one_time'=>'مرة','monthly'=>'شهري','termly'=>'فصلي','yearly'=>'سنوي'][$t->frequency] }}</td>
                        <td>{{ number_format($t->amount) }}</td>
                        <td><span class="badge bg-{{ $t->is_active?'success':'secondary' }}">{{ $t->is_active?'مفعّل':'متوقف' }}</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary" wire:click="edit({{ $t->id }})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-sm btn-success" wire:click="openGenerate({{ $t->id }})"><i class="fas fa-bolt"></i> توليد الاستحقاقات</button>
                            <button class="btn btn-sm btn-outline-danger" wire:click="delete({{ $t->id }})" onclick="return confirm('حذف هذا النوع؟')"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">لا توجد أنواع رسوم — أضف نوعاً جديداً أو ابدأ بالبحث.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $types->links() }}
    </div>

    {{-- نافذة توليد الاستحقاقات --}}
    @if($showGenerateModal)
    <div class="modal-backdrop fade show" wire:click.self="$set('showGenerateModal', false)"></div>
    <div class="modal fade show d-block" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" wire:submit.prevent="generateAssignments">
                <div class="modal-header"><h6 class="modal-title">توليد استحقاقات الرسوم للشعبة</h6>
                    <button type="button" class="btn-close" wire:click="$set('showGenerateModal', false)"></button></div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-md-4"><label class="form-label small">المرحلة</label><input wire:model="gen_grade_id" type="number" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small">الفصل</label><input wire:model="gen_classroom_id" type="number" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small">الشعبة</label><input wire:model="gen_section_id" type="number" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small">الفصل الدراسي</label>
                            <select wire:model="gen_term" class="form-select form-select-sm"><option value="first">الأول</option><option value="second">الثاني</option><option value="summer">الصيفي</option></select></div>
                        <div class="col-md-4"><label class="form-label small">الشهر (للشهري YYYY-MM)</label><input wire:model="gen_month" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small">تاريخ الاستحقاق</label><input wire:model="gen_due_date" type="date" class="form-control form-control-sm"></div>
                    </div>
                    <div class="form-text mt-2">يتم التوليد في الخلفية (transaction + chunk 500) — أقل من 3 ثوانٍ لـ 500 استحقاق.</div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success btn-sm" type="submit"><i class="fas fa-bolt"></i> توليد الآن</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
