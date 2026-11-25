<div class="dropdown" wire:poll.30s="refreshData" dir="rtl">
    <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-bell"></i>
        @if($unreadCount > 0)
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
        </span>
        @endif
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:300px; max-width:90vw;">
        <li class="px-3 py-2 d-flex justify-content-between align-items-center border-bottom">
            <span class="fw-bold small">الإشعارات</span>
            @if($unreadCount > 0)
            <button wire:click="markAllRead" class="btn btn-link btn-sm p-0 text-muted">تعليم الكل كمقروء</button>
            @endif
        </li>
        @forelse($latest as $n)
        <li class="px-3 py-2 border-bottom {{ $n['read'] ? '' : 'bg-light' }}" wire:click="markRead('{{ $n['id'] }}')" style="cursor:pointer">
            <div class="d-flex justify-content-between">
                <span class="fw-semibold small">{{ $n['title'] }}</span>
                @if(!$n['read'])<span class="badge bg-primary rounded-pill">جديد</span>@endif
            </div>
            <div class="text-muted" style="font-size:12px">{{ \Illuminate\Support\Str::limit($n['body'], 60) }}</div>
            <small class="text-muted">{{ $n['created'] }}</small>
        </li>
        @empty
        <li class="px-3 py-3 text-center text-muted small">لا إشعارات</li>
        @endforelse
        <li class="text-center border-top"><a href="{{ route('notifications.all') }}" class="d-block py-2 small text-primary">عرض كل الإشعارات</a></li>
    </ul>
</div>
