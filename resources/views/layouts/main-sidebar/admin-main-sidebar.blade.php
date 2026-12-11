<div class="scrollbar side-menu-bg" style="overflow: scroll">
    <ul class="nav navbar-nav side-menu" id="sidebarnav">
        {{-- Multi-School: إدارة المدارس (super_admin فقط) --}}
        @if ((auth('web')->user()->role ?? '') === 'super_admin')
        <li>
            <a href="{{ route('schools.index') }}">
                <div class="pull-left"><i class="ti-server"></i><span class="right-nav-text">المدارس</span></div>
                <div class="clearfix"></div>
            </a>
        </li>
        <li>
            {{-- مركز القيادة فقط: زر "المستخدمون والصلاحيات" يظهر حصرياً داخل
                 المدرسة الافتراضية (slug='default') للمدير العام. لا يراه مديرو
                 المدارس الأخرى ولا أي عضو، والتحكم كامل من هنا فقط. --}}
            @if ((auth('web')->user()->role ?? '') === 'super_admin' && optional(tenant())->slug === 'default')
            <a href="{{ route('users.index') }}">
                <div class="pull-left"><i class="ti-user"></i><span class="right-nav-text">المستخدمون والصلاحيات</span></div>
                <div class="clearfix"></div>
            </a>
            @endif
        </li>
        @endif
        <!-- menu item Dashboard-->
        <li>
            <a href="{{ url('/dashboard') }}">
                <div class="pull-left"><i class="ti-home"></i><span class="right-nav-text">{{trans('main_trans.Dashboard')}}</span>
                </div>
                <div class="clearfix"></div>
            </a>
        </li>
        <!-- menu title -->
        <li class="mt-10 mb-10 text-muted pl-4 font-medium menu-title">{{trans('main_trans.Programname')}} </li>

        <!-- Grades-->
        @perm('grades')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Grades-menu">
                <div class="pull-left"><i class="fas fa-school"></i><span
                        class="right-nav-text">{{trans('main_trans.Grades')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Grades-menu" class="collapse" data-parent="#sidebarnav">
                <li><a href="{{route('Grades.index')}}">{{trans('main_trans.Grades_list')}}</a></li>

            </ul>
        </li>
        @endperm
        <!-- classes-->
        @perm('grades')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#classes-menu">
                <div class="pull-left"><i class="fa fa-building"></i><span
                        class="right-nav-text">{{trans('main_trans.classes')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="classes-menu" class="collapse" data-parent="#sidebarnav">
                <li><a href="{{route('Classrooms.index')}}">{{trans('main_trans.List_classes')}}</a></li>
            </ul>
        </li>
        @endperm


        <!-- sections-->
        @perm('grades')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#sections-menu">
                <div class="pull-left"><i class="fas fa-chalkboard"></i></i><span
                        class="right-nav-text">{{trans('main_trans.sections')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="sections-menu" class="collapse" data-parent="#sidebarnav">
                <li><a href="{{route('Sections.index')}}">{{trans('main_trans.List_sections')}}</a></li>
            </ul>
        </li>
        @endperm


        <!-- students-->
        @perm('students')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#students-menu"><i class="fas fa-user-graduate"></i>{{trans('main_trans.students')}}<div class="pull-right"><i class="ti-plus"></i></div><div class="clearfix"></div></a>
            <ul id="students-menu" class="collapse">
                <li>
                    <a href="javascript:void(0);" data-toggle="collapse" data-target="#Student_information">{{trans('main_trans.Student_information')}}<div class="pull-right"><i class="ti-plus"></i></div><div class="clearfix"></div></a>
                    <ul id="Student_information" class="collapse">
                        <li> <a href="{{route('Students.create')}}">{{trans('main_trans.add_student')}}</a></li>
                        <li> <a href="{{route('Students.index')}}">{{trans('main_trans.list_students')}}</a></li>
                    </ul>
                </li>

                <li>
                    <a href="javascript:void(0);" data-toggle="collapse" data-target="#Students_upgrade">{{trans('main_trans.Students_Promotions')}}<div class="pull-right"><i class="ti-plus"></i></div><div class="clearfix"></div></a>
                    <ul id="Students_upgrade" class="collapse">
                        <li> <a href="{{route('Promotion.index')}}">{{trans('main_trans.add_Promotion')}}</a></li>
                        <li> <a href="{{route('Promotion.create')}}">{{trans('main_trans.list_Promotions')}}</a> </li>
                        <li> <a href="{{route('auto_promotion.index')}}">{{trans('AutoPromotion_trans.title')}}</a></li>
                        <li> <a href="{{route('auto_promotion.logs')}}">{{trans('AutoPromotion_trans.logs_title')}}</a></li>
                    </ul>
                </li>

                <li>
                    <a href="javascript:void(0);" data-toggle="collapse" data-target="#Graduate students">{{trans('main_trans.Graduate_students')}}<div class="pull-right"><i class="ti-plus"></i></div><div class="clearfix"></div></a>
                    <ul id="Graduate students" class="collapse">
                        <li> <a href="{{route('Graduated.create')}}">{{trans('main_trans.add_Graduate')}}</a> </li>
                        <li> <a href="{{route('Graduated.index')}}">{{trans('main_trans.list_Graduate')}}</a> </li>
                    </ul>
                </li>
            </ul>
        </li>
        @endperm



        <!-- Teachers-->
        @perm('teachers')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Teachers-menu">
                <div class="pull-left"><i class="fas fa-chalkboard-teacher"></i></i><span
                        class="right-nav-text">{{trans('main_trans.Teachers')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Teachers-menu" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('Teachers.index')}}">{{trans('main_trans.List_Teachers')}}</a> </li>
            </ul>
        </li>
        @endperm


        <!-- Parents-->
        @perm('parents')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Parents-menu">
                <div class="pull-left"><i class="fas fa-user-tie"></i><span
                        class="right-nav-text">{{trans('main_trans.Parents')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Parents-menu" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{url('add_parent')}}">{{trans('main_trans.List_Parents')}}</a> </li>
                <li> <a href="{{ route('admin.parents.index') }}"><i class="fas fa-link"></i> ربط الأبناء بولي الأمر</a> </li>
            </ul>
        </li>
        @endperm

        <!-- Accounts-->
        @perm('fees')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Accounts-menu">
                <div class="pull-left"><i class="fas fa-money-bill-wave-alt"></i><span
                        class="right-nav-text">{{trans('main_trans.Accounts')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Accounts-menu" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('Fees.index')}}">الرسوم الدراسية</a> </li>
                <li> <a href="{{route('Fees_Invoices.index')}}">الفواتير</a> </li>
                <li> <a href="{{route('receipt_students.index')}}">سندات القبض</a> </li>
                <li> <a href="{{route('ProcessingFee.index')}}">استبعاد رسوم</a> </li>
                <li> <a href="{{route('Payment_students.index')}}">سندت الصرف</a> </li>
            </ul>
        </li>
        @endperm

        <!-- Attendance-->
        @perm('attendance')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Attendance-icon">
                <div class="pull-left"><i class="fas fa-calendar-alt"></i><span class="right-nav-text">{{trans('main_trans.Attendance')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Attendance-icon" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('Attendance.index')}}">قائمة الطلاب</a> </li>
            </ul>
        </li>
        @endperm

        <!-- Subjects-->
        @perm('subjects')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Subjects">
                <div class="pull-left"><i class="fas fa-book-open"></i><span class="right-nav-text">المواد الدراسية</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Subjects" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('subjects.index')}}">قائمة المواد</a> </li>
            </ul>
        </li>
        @endperm

        <!-- Quizzes-->
        @perm('quizzes')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Exams-icon">
                <div class="pull-left"><i class="fas fa-book-open"></i><span class="right-nav-text">الاختبارات</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Exams-icon" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('Quizzes.index')}}">قائمة الاختبارات</a> </li>
                <li> <a href="{{route('Questions.index')}}">قائمة الاسئلة</a> </li>
            </ul>
        </li>
        @endperm


        <!-- library-->
        @perm('library')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#library-icon">
                <div class="pull-left"><i class="fas fa-book"></i><span class="right-nav-text">{{trans('main_trans.library')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="library-icon" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('library.index')}}">قائمة الكتب</a> </li>
            </ul>
        </li>
        @endperm


        <!-- Online classes-->
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Onlineclasses-icon">
                <div class="pull-left"><i class="fas fa-video"></i><span class="right-nav-text">{{trans('main_trans.Onlineclasses')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Onlineclasses-icon" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('online_classes.index')}}">حصص اونلاين مع زوم</a> </li>
            </ul>
        </li>


        <!-- Reports & Tools (Excel + PDF) -->
        @perm('reports')
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Reports-icon">
                <div class="pull-left"><i class="fas fa-file-export"></i><span class="right-nav-text">التقارير والأدوات</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Reports-icon" class="collapse" data-parent="#sidebarnav">
                <li> <a href="{{route('excel.index')}}"><i class="fas fa-file-excel"></i> استيراد وتصدير Excel</a> </li>
                <li> <a href="{{url('pdf/attendance-matrix')}}" target="_blank"><i class="fas fa-print"></i> كشف الحضور الشهري</a> </li>
                <li> <a href="{{route('activitylog.index')}}"><i class="fas fa-history"></i> سجل النشاطات</a> </li>
                <li> <a href="{{route('backup.index')}}"><i class="fas fa-database"></i> النسخ الاحتياطي</a> </li>
            </ul>
        </li>
        @endperm

        <!-- Notifications -->
        <li>
            <a href="{{route('notifications.index')}}"><i class="fas fa-bell"></i><span class="right-nav-text">{{trans('Sidebar_trans.Notifications')}} </span></a>
        </li>

        <!-- Announcements -->
        @perm('announcements')
        <li>
            <a href="{{route('announcements.index')}}"><i class="fas fa-bullhorn"></i><span class="right-nav-text">لوحة الإعلانات </span></a>
        </li>
        @endperm

        <!-- WhatsApp Integration -->
        <li>
            <a href="{{route('whatsapp.index')}}"><i class="fab fa-whatsapp"></i><span class="right-nav-text">{{trans('WhatsApp_trans.whatsapp_integration')}} </span></a>
        </li>

        <!-- Settings-->
        @perm('settings')
        <li>
            <a href="{{route('settings.index')}}"><i class="fas fa-cogs"></i><span class="right-nav-text">{{trans('main_trans.Settings')}} </span></a>
        </li>
        @endperm

        <!-- الميزات المتقدمة (Feature 1-12) -->
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#adv-features-icon">
                <div class="pull-left"><i class="fas fa-star"></i><span class="right-nav-text">الميزات المتقدمة</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul class="collapse" id="adv-features-icon">
                <li> <a href="{{route('fees-advanced.index')}}"><i class="fas fa-money-bill-wave"></i> الرسوم المتقدمة</a> </li>
                <li> <a href="{{route('violations.record')}}"><i class="fas fa-exclamation-triangle"></i> الانضباط والسلوك</a> </li>
                <li> <a href="{{route('violations.report')}}"><i class="fas fa-chart-bar"></i> تقرير المخالفات</a> </li>
                <li> <a href="{{route('timetable.index')}}"><i class="fas fa-calendar-plus"></i> إضافة جدول حصص مدرسي</a> </li>
                <li> <a href="{{route('attendance.excuses')}}"><i class="fas fa-file-medical"></i> مراجعة مبررات الغياب</a> </li>
                <li> <a href="{{route('attendance.monthly')}}"><i class="fas fa-chart-line"></i> التقرير الشهري للحضور</a> </li>
                <li> <a href="{{route('custom-fields.index')}}"><i class="fas fa-sliders-h"></i> الحقول المخصصة</a> </li>
                <li> <a href="{{route('reports.bulk.form')}}"><i class="fas fa-file-export"></i> تقارير PDF جماعية</a> </li>
                <li> <a href="{{route('notifications.all')}}"><i class="fas fa-bell"></i> مركز الإشعارات</a> </li>
                <li> <a href="{{route('notifications.preferences')}}"><i class="fas fa-cog"></i> تفضيلات الإشعارات</a> </li>
                <li> <a href="{{route('import.form')}}"><i class="fas fa-file-import"></i> استيراد معزّز</a> </li>
                <li> <a href="{{route('export.form')}}"><i class="fas fa-file-export"></i> تصدير معزّز</a> </li>
                <li> <a href="{{route('promotion.wizard')}}"><i class="fas fa-graduation-cap"></i> ترقية الفصول</a> </li>
                <li> <a href="{{route('scheduler.index')}}"><i class="fas fa-clock"></i> المهام المجدولة</a> </li>
                <li> <a href="{{route('system.index')}}"><i class="fas fa-server"></i> النظام والصيانة</a> </li>
            </ul>
        </li>

        <!-- Users-->
        <li>
            <a href="javascript:void(0);" data-toggle="collapse" data-target="#Users-icon">
                <div class="pull-left"><i class="fas fa-users"></i><span class="right-nav-text">{{trans('main_trans.Users')}}</span></div>
                <div class="pull-right"><i class="ti-plus"></i></div>
                <div class="clearfix"></div>
            </a>
            <ul id="Users-icon" class="collapse" data-parent="#sidebarnav">
                <li> <a href="fontawesome-icon.html">font Awesome</a> </li>
                <li> <a href="themify-icons.html">Themify icons</a> </li>
                <li> <a href="weather-icon.html">Weather icons</a> </li>
            </ul>
        </li>

    </ul>
</div>
