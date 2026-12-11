<div class="scrollbar side-menu-bg" style="overflow: scroll">
    <ul class="nav navbar-nav side-menu" id="sidebarnav">
        <!-- menu item Dashboard-->
        <li>
            <a href="{{ route('dashboard.Students') }}">
                <div class="pull-left"><i class="ti-home"></i><span
                        class="right-nav-text">{{trans('main_trans.Dashboard')}}</span>
                </div>
                <div class="clearfix"></div>
            </a>
        </li>
        <!-- menu title -->
        <li class="mt-10 mb-10 text-muted pl-4 font-medium menu-title">{{trans('main_trans.Programname')}} </li>


        <!-- الامتحانات-->
        <li>
            <a href="{{route('student_exams.index')}}"><i class="fas fa-book-open"></i><span
                    class="right-nav-text">الامتحانات</span></a>
        </li>

        <!-- جدول حصصي -->
        <li>
            <a href="{{ route('student.timetable') }}"><i class="fas fa-table"></i><span
                    class="right-nav-text">جدول حصصي</span></a>
        </li>

        <!-- المواد الدراسية -->
        <li>
            <a href="{{ url('/en/student_subjects') }}"><i class="fas fa-book-reader"></i><span
                    class="right-nav-text">المواد الدراسية</span></a>
        </li>

        <!-- واجباتي -->
        <li>
            <a href="{{ url('/en/my_homework') }}"><i class="fas fa-tasks"></i><span
                    class="right-nav-text">واجباتي</span></a>
        </li>

        <!-- درجاتي -->
        <li>
            <a href="{{ route('student.grades') }}"><i class="fas fa-award"></i><span
                    class="right-nav-text">درجاتي</span></a>
        </li>

        <!-- إنجازاتي -->
        <li>
            <a href="{{ route('student.achievements') }}"><i class="fas fa-trophy"></i><span
                    class="right-nav-text">إنجازاتي</span></a>
        </li>

        <!-- مساعدة -->
        <li>
            <a href="{{ route('student.help') }}"><i class="fas fa-question-circle"></i><span
                    class="right-nav-text">المساعدة</span></a>
        </li>

        <!-- Settings-->
        <li>
            <a href="{{route('profile-student.index')}}"><i class="fas fa-id-card-alt"></i><span
                    class="right-nav-text">الملف الشخصي</span></a>
        </li>

        <!-- لوحة الإعلانات -->
        <li>
            <a href="{{route('student.announcements')}}"><i class="fas fa-bullhorn"></i><span
                    class="right-nav-text">لوحة الإعلانات</span></a>
        </li>

    </ul>
</div>
