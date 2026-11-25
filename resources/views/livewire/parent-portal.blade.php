<div class="container-fluid py-2" dir="rtl">
    <div class="row g-2">
        @foreach($children as $c)
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <h6 class="card-title mb-1">{{ $c['name'] }}</h6>
                        <span class="badge bg-light text-dark small">{{ $c['grade'] }} / {{ $c['classroom'] }}</span>
                    </div>
                    <div class="row text-center mt-2 small">
                        <div class="col-4"><div class="fw-bold text-success fs-5">{{ $c['gpa'] ?? '-' }}</div><div class="text-muted">المعدّل</div></div>
                        <div class="col-4"><div class="fw-bold text-warning fs-5">{{ number_format($c['fees_due'],0) }}</div><div class="text-muted">رسوم مستحقة</div></div>
                        <div class="col-4"><div class="fw-bold text-danger fs-5">{{ $c['violations'] }}</div><div class="text-muted">مخالفات</div></div>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between small">
                        <span class="text-success">حاضر: {{ $c['present'] }}</span>
                        <span class="text-danger">غائب: {{ $c['absent'] }}</span>
                    </div>
                    <div class="mt-2 d-grid gap-1">
                        <a href="{{ route('parent.student.detail', $c['id']) }}" class="btn btn-outline-primary btn-sm">تفاصيل الابن</a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="card shadow-sm mt-3">
        <div class="card-header bg-white"><h6 class="mb-0"><i class="fas fa-bell"></i> تفضيلات الإشعارات</h6></div>
        <div class="card-body" wire:submit.prevent="savePreferences">
            <div class="row small">
                <div class="col-6 col-md-4 mb-2">
                    <div class="form-check"><input type="checkbox" wire:model="notify_fee" class="form-check-input" id="nf"><label class="form-check-label" for="nf">الرسوم</label></div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                    <div class="form-check"><input type="checkbox" wire:model="notify_grade" class="form-check-input" id="ng"><label class="form-check-label" for="ng">الدرجات</label></div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                    <div class="form-check"><input type="checkbox" wire:model="notify_violation" class="form-check-input" id="nv"><label class="form-check-label" for="nv">المخالفات</label></div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                    <div class="form-check"><input type="checkbox" wire:model="notify_attendance" class="form-check-input" id="na"><label class="form-check-label" for="na">الحضور</label></div>
                </div>
                <div class="col-6 col-md-4 mb-2">
                    <div class="form-check"><input type="checkbox" wire:model="notify_payment" class="form-check-input" id="np"><label class="form-check-label" for="np">المدفوعات</label></div>
                </div>
            </div>
            <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-save"></i> حفظ التفضيلات</button>
        </div>
    </div>
</div>
