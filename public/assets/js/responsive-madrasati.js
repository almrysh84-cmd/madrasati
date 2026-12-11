/* ============================================================
   madrasati — منطق التجاوب: زر همبرغر + قائمة جانبية منزلقة
   يعمل فوق jQuery الموجود. لا يلمس سلوك القالب على الكمبيوتر.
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
        btn.innerHTML = '<i class="fa-solid fa-bars"></i>';
        // أول عنصر في الترويسة (شعار) — نضع الزر قبله ليظهر في بداية الترويسة.
        header.insertBefore(btn, header.firstChild);

        // طبقة التعتيم
        var backdrop = document.createElement('div');
        backdrop.className = 'madrasati-backdrop';
        document.body.appendChild(backdrop);

        var sidebar = document.querySelector('.side-menu-fixed');
        if (!sidebar) { return; }

        function open() {
            sidebar.classList.add('sidebar-open');
            backdrop.classList.add('show');
            btn.setAttribute('aria-expanded', 'true');
            btn.innerHTML = '<i class="fa-solid fa-xmark"></i>';
        }
        function close() {
            sidebar.classList.remove('sidebar-open');
            backdrop.classList.remove('show');
            btn.setAttribute('aria-expanded', 'false');
            btn.innerHTML = '<i class="fa-solid fa-bars"></i>';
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
        // أغلق عند تكبير النافذة لحجم الكمبيوتر
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) { close(); }
        });
        // Esc يغلق القائمة
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { close(); }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
