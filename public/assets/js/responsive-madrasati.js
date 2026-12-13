/* ============================================================
   madrasati — منطق التجاوب: زر همبرغر + قائمة جانبية منزلقة
   يعمل فوق jQuery الموجود. الشريط الجانبي مخفيٌّ افتراضياً على كل
   الشاشات ولا يظهر إلا بالضغط على زر الهمبرغر في الترويسة.

   ثبات القائمة (طلب المستخدم):
   - الضغط على أي خيار/رابط داخل القائمة لا يغلقها، وحالة "مفتوحة"
     تُحفظ في localStorage فتعود القائمة مفتوحة بعد التنقل بين الصفحات.
   - الإغلاق فقط بزر الهمبرغر (أو Esc أو النقر خارجها).
   - دبوس تثبيت 🔗 داخل القائمة: عند التثبيت تبقى القائمة مفتوحة
     دائماً وتختفي طبقة التعتيم لتصبح باقي الصفحة قابلة للاستخدام.
   ============================================================ */
(function () {
    var OPEN_KEY = 'madrasati_sidebar_open';
    var PIN_KEY = 'madrasati_sidebar_pinned';

    function lsGet(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }
    function lsSet(key, val) {
        try {
            if (val === null) { localStorage.removeItem(key); } else { localStorage.setItem(key, val); }
        } catch (e) { /* التخزين غير متاح — نتجاهل بهدوء */ }
    }

    function init() {
        // أنشئ زر الهمبرغر إن لم يكن موجوداً، وألصقه في بداية الترويسة.
        if (document.querySelector('.madrasati-menu-toggle')) { return; }
        var header = document.querySelector('.admin-header.navbar');
        if (!header) { return; }

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'madrasati-menu-toggle';
        btn.setAttribute('aria-label', 'فتح القائمة');
        btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML = '<span class="menu-bars"><span></span><span></span><span></span></span>';
        // أول عنصر في الترويسة (شعار) — نضع الزر قبله ليظهر في بداية الترويسة.
        header.insertBefore(btn, header.firstChild);

        // طبقة التعتيم
        var backdrop = document.createElement('div');
        backdrop.className = 'madrasati-backdrop';
        document.body.appendChild(backdrop);

        var sidebar = document.querySelector('.side-menu-fixed');
        if (!sidebar) { return; }

        // دبوس التثبيت: أول عنصر داخل القائمة، يبقى ظاهراً أثناء التمرير
        var pin = document.createElement('button');
        pin.type = 'button';
        pin.className = 'madrasati-sidebar-pin';
        pin.setAttribute('aria-label', 'تثبيت القائمة');
        pin.setAttribute('title', 'تثبيت القائمة (تبقى مفتوحة دائماً)');
        pin.innerHTML = '<i class="fa-solid fa-thumbtack"></i>';
        sidebar.insertBefore(pin, sidebar.firstChild);

        var barsHtml = '<span class="menu-bars"><span></span><span></span><span></span></span>';
        var xHtml = '<i class="fa-solid fa-xmark"></i>';

        function isPinned() { return lsGet(PIN_KEY) === '1'; }

        function syncPin() {
            pin.classList.toggle('is-pinned', isPinned());
            pin.setAttribute('aria-pressed', isPinned() ? 'true' : 'false');
            pin.setAttribute('title', isPinned() ? 'إلغاء تثبيت القائمة' : 'تثبيت القائمة (تبقى مفتوحة دائماً)');
        }

        function open(opts) {
            opts = opts || {};
            sidebar.classList.add('sidebar-open');
            if (opts.instant) { sidebar.classList.add('madrasati-no-anim'); }
            // التعتيم يظهر فقط عندما تكون القائمة غير مثبَّتة
            backdrop.classList.toggle('show', !isPinned());
            btn.setAttribute('aria-expanded', 'true');
            btn.innerHTML = xHtml;
            lsSet(OPEN_KEY, '1');
            if (opts.instant) {
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () { sidebar.classList.remove('madrasati-no-anim'); });
                });
            }
        }
        function close() {
            sidebar.classList.remove('sidebar-open');
            backdrop.classList.remove('show');
            btn.setAttribute('aria-expanded', 'false');
            btn.innerHTML = barsHtml;
            lsSet(OPEN_KEY, null);
        }
        function toggle() {
            if (sidebar.classList.contains('sidebar-open')) {
                // الإغلاق بالزر يلغي التثبيت أيضاً — كي لا تعود القائمة
                // مفتوحة من تلقاء نفسها بعد التنقل وهي "مغلقة" بإرادتك.
                if (isPinned()) { lsSet(PIN_KEY, null); syncPin(); }
                close();
            } else { open(); }
        }

        // استعادة الحالة عند تحميل الصفحة: مثبَّتة → تفتح دائماً،
        // أو كانت مفتوحة قبل التنقل → تعود مفتوحة بلا حركة وامضة.
        syncPin();
        if (isPinned() || lsGet(OPEN_KEY) === '1') {
            open({ instant: true });
        }

        btn.addEventListener('click', toggle);
        backdrop.addEventListener('click', close);
        // ملاحظة: الضغط على خيار/رابط داخل القائمة لا يغلقها — الحالة
        // محفوظة فتعود القائمة مفتوحة بعد تحميل الصفحة الجديدة.

        // دبوس التثبيت
        pin.addEventListener('click', function (e) {
            e.stopPropagation();
            if (isPinned()) {
                lsSet(PIN_KEY, null); // إلغاء التثبيت: تعود لوضع التعتيم العادي
                backdrop.classList.toggle('show', sidebar.classList.contains('sidebar-open'));
            } else {
                lsSet(PIN_KEY, '1');
                open(); // التثبيت يفتح القائمة فوراً ويخفي التعتيم
            }
            syncPin();
        });

        // Esc يعامل كزر الإغلاق: يغلق القائمة ويلغي التثبيت إن كانت مثبَّتة
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && sidebar.classList.contains('sidebar-open')) {
                if (isPinned()) { lsSet(PIN_KEY, null); syncPin(); }
                close();
            }
        });
    }

    /* ============================================================
       تمرير الجداول على الجوال: أي <table> غير موجودة داخل حاوية
       تمرير تُغلَّف تلقائياً بـ <div class="table-responsive"> حتى
       تُمرَّر أفقياً بإصبع الجوال بدل أن تُقصّ وتتعذّر أزرارها
       (مثل: تحضير الطلاب للمعلم، الاختبارات للطالب، التقارير…).
       يعمل على كل الصفحات ويغطّي تحديثات Livewire/AJAX لاحقاً.
       ============================================================ */
    function wrapWideTables(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var tables = scope.querySelectorAll('table');
        for (var i = 0; i < tables.length; i++) {
            var t = tables[i];
            // تجاهل ما هو داخل حاوية تمرير أصلاً، أو ما استُثني صراحةً
            if (t.closest('.table-responsive, .madrasati-scroll-x, [data-no-scroll]')) { continue; }
            var wrap = document.createElement('div');
            wrap.className = 'table-responsive madrasati-scroll-x';
            t.parentNode.insertBefore(wrap, t);
            wrap.appendChild(t);
        }
    }

    var wrapQueued = false;
    function scheduleWrap() {
        if (wrapQueued) { return; }
        wrapQueued = true;
        requestAnimationFrame(function () {
            wrapQueued = false;
            wrapWideTables(document);
        });
    }

    function initTableScroll() {
        wrapWideTables(document);
        // Livewire/AJAX: راقب إضافات DOM الجديدة وغلّف أي جدول جديد
        if (typeof MutationObserver !== 'undefined') {
            var mo = new MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    if (mutations[i].addedNodes.length) { scheduleWrap(); return; }
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
        document.addEventListener('DOMContentLoaded', initTableScroll);
    } else {
        init();
        initTableScroll();
    }
})();
