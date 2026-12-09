<div>
    <div>
        <div>
            <div id='calendar-container' wire:ignore>
                <div id='calendar'></div>
            </div>
        </div>
        @push('scripts')
            <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.3.1/main.min.js'></script>

            <script>
                document.addEventListener('livewire:load', function () {
                    var Calendar = FullCalendar.Calendar;
                    var Draggable = FullCalendar.Draggable;
                    var calendarEl = document.getElementById('calendar');
                    var checkbox = document.getElementById('drop-remove');
                    var data = @this.events;
                    var calendar = new Calendar(calendarEl, {
                        direction: 'rtl',
                        headerToolbar: {
                            left: 'prev,next today',
                            center: 'title',
                            right: 'dayGridMonth,dayGridWeek,listWeek'
                        },
                        buttonText: { today: 'اليوم', month: 'شهر', week: 'أسبوع', list: 'قائمة', day: 'يوم' },
                        dayMaxEvents: true,
                        height: 'auto',
                        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: true },
                        events: JSON.parse(data),
                    });
                    calendar.render();
                @this.on(`refreshCalendar`, () => {
                    calendar.refetchEvents()
                });
                });
            </script>
            <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.3.1/main.min.css' rel='stylesheet'/>
        @endpush
    </div>

</div>
