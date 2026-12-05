{{--
    تقويم أحداث خفيف (plain JS + FullCalendar) — بديل لمكوّن Livewire:Calendar.
    لا يتطلب تشغيل Livewire (الذي يضيف ~4-10s على كل طلب بارد على Vercel serverless).
    يجلب الأحداث من /dashboard/events (JSON) ويسمح بالإضافة عبر AJAX.
--}}
<div id="calendar-static-container" class="mb-3">
    <div id="calendar-static"></div>
</div>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.3.1/main.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.3.1/main.min.css" rel="stylesheet">
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof FullCalendar === 'undefined') return;
        var calEl = document.getElementById('calendar-static');
        if (!calEl) return;
        var eventsUrl = "{{ route('dashboard.events') }}";
        var csrf = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = csrf ? csrf.getAttribute('content') : '';
        var calendar = new FullCalendar.Calendar(calEl, {
            initialView: 'dayGridMonth',
            locale: 'ar',
            isRTL: true,
            height: 480,
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek' },
            events: eventsUrl,
            displayEventTime: false,
            editable: true,
            selectable: true,
            dateClick: function(info) {
                var title = prompt('ادخل عنوان الحدث');
                if (title) {
                    fetch(eventsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ title: title, start: info.dateStr })
                    }).then(function(r) { return r.json(); }).then(function(ev) {
                        calendar.addEvent({ id: ev.id, title: ev.title, start: ev.start, allDay: true });
                        alert('تمت إضافة الحدث بنجاح');
                    }).catch(function(){ alert('تعذّرت إضافة الحدث'); });
                }
            }
        });
        calendar.render();
    });
    </script>
@endpush
