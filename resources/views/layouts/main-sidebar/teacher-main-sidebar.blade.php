<div class="scrollbar side-menu-bg" style="overflow: scroll">
    <ul class="nav navbar-nav side-menu" id="sidebarnav">
        <!-- menu item Dashboard-->
        <li>
            <a href="{{ url('/teacher/dashboard') }}">
                <div class="pull-left"><i class="ti-home"></i><span
                        class="right-nav-text">{{trans('main_trans.Dashboard')}}</span>
                </div>
                <div class="clearfix"></div>
            </a>
        </li>
        <!-- menu title -->
        <li class="mt-10 mb-10 text-muted pl-4 font-medium menu-title">{{trans('main_trans.Programname')}} </li>

        <!-- الاقسام-->
        <li>
            <a href="{{route('sections')}}"><i class="fas fa-chalkboard"></i><span
                    class="right-nav-text">الاقسام</span></a>
        </li>

        <!-- الطلاب-->
        <li>
            <a href="{{route('student.index')}}"><i class="fas fa-user-graduate"></i><span
                    class="right-nav-text">الطلاب</span></a>
        </li>

        <!-- الحضور والغياب (تسجيل يومي للطلاب) — مدخل مستقل واضح للمعلم -->
        <li>
            <a href="{{route('student.index')}}"><i class="fas fa-clipboard-check"></i><span
                    class="right-nav-text">الحضور والغياب</span></a>
        </li>

        <!-- الواجبات -->
        <li>
            <a href="{{route('homework.index')}}"><i class="fas fa-tasks"></i><span
                    class="right-nav-text">الواجبات</span></a>
        </li>

        <!-- جدول حصصي -->
        <li>
            <a href="{{route('teacher.timetable.grid')}}"><i class="fas fa-table"></i><span
                    class="right-nav-text">جدول حصصي</span></a>
        </li>

        <!-- التقديرات -->
        <li>
            <a href="{{route('grades.index')}}"><i class="fas fa-clipboard-list"></i><span
                    class="right-nav-text">التقديرات</span></a>
        </li>

        <!-- الاختبارات-->
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#sections-menu">
                <div class="pull-left"><i class="fas fa-chalkboard"></i><span
                        class="right-nav-text">الاختبارات</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="sections-menu" class="collapse" data-parent="#sidebarnav">
                <li><a href="{{route('quizzes.index')}}">قائمة الاختبارات</a></li>
                <li><a href="{{route('question_bank.index')}}">بنك الأسئلة المركزي</a></li>
            </ul>

        </li>


        <!-- Online classes-->
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Onlineclasses-icon">
                <div class="pull-left"><i class="fas fa-video"></i><span class="right-nav-text">{{trans('main_trans.Onlineclasses')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Onlineclasses-icon" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('online_zoom_classes.index')}}">حصص اونلاين مع زوم</a> </li>
            </ul>
        </li>


        <!-- sections-->
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#sections-menu1">
                <div class="pull-left"><i class="fas fa-chalkboard"></i><span
                        class="right-nav-text">التقارير</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="sections-menu1" class="collapse" data-parent="#sidebarnav">
                <li><a href="{{route('attendance.report')}}">تقرير الحضور والغياب</a></li>
                <li><a href="{{route('grades.report')}}">تقرير التقديرات</a></li>
                <li><a href="#">تقرير الامتحانات</a></li>
            </ul>

        </li>

        <!-- الملف الشخصي-->
        <li>
            <a href="{{route('profile.show')}}"><i class="fas fa-id-card-alt"></i><span
                    class="right-nav-text">الملف الشخصي</span></a>
        </li>

        <!-- إعلاناتي (إنشاء + إدارة) -->
        <li>
            <a href="{{route('teacher.announcements.index')}}"><i class="fas fa-bullhorn"></i><span
                    class="right-nav-text">إعلاناتي للطلاب</span></a>
        </li>

        <!-- الرسائل (محادثة مع أولياء الأمور) -->
        <li>
            <a href="{{route('teacher.messages.index')}}"><i class="fas fa-comments"></i><span
                    class="right-nav-text">رسائل أولياء الأمور</span></a>
        </li>

        <!-- الرسائل (محادثة مع الطلاب) -->
        <li>
            <a href="{{route('teacher.student_messages.index')}}"><i class="fas fa-user-graduate"></i><span
                    class="right-nav-text">رسائل الطلاب</span></a>
        </li>

        <!-- لوحة الإعلانات (عرض الإعلانات الواردة من الإدارة) -->
        <li>
            <a href="{{route('teacher.announcements')}}"><i class="fas fa-info-circle"></i><span
                    class="right-nav-text">إعلانات الإدارة</span></a>
        </li>
    </ul>
</div>
