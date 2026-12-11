/* ============================================================
   madrasati — منطق التجاوب: زر همبرغر + قائمة جانبية منزلقة
   يعمل فوق jQuery الموجود. الشريط الجانبي مخفيٌّ افتراضياً على كل
   الشاشات ولا يظهر إلا بالضغط على زر الهمبرغر في الترويسة.
   ============================================================ */
(function () {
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

        var barsHtml = '<span class="menu-bars"><span></span><span></span><span></span></span>';
        var xHtml = '<i class="fa-solid fa-xmark"></i>';

        function open() {
            sidebar.classList.add('sidebar-open');
            backdrop.classList.add('show');
            btn.setAttribute('aria-expanded', 'true');
            btn.innerHTML = xHtml;
        }
        function close() {
            sidebar.classList.remove('sidebar-open');
            backdrop.classList.remove('show');
            btn.setAttribute('aria-expanded', 'false');
            btn.innerHTML = barsHtml;
        }
        function toggle() {
            if (sidebar.classList.contains('sidebar-open')) { close(); } else { open(); }
        }

        btn.addEventListener('click', toggle);
        backdrop.addEventListener('click', close);
        // أغلق القائمة عند اختيار أي رابط داخلها (تجربة جوال طبيعية)
        sidebar.addEventListener('click', function (e) {
            if (e.target.closest('a')) { close(); }
        });
        // Esc يغلق القائمة
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { close(); }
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
