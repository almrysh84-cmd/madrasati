# Feature 14 — خطة المواد والصفوف والفصول (Curriculum Plan)

إعداد أساسي يُنشأ **تلقائياً** لكل مدرسة جديدة، ويُستخدم لاحقاً في تسجيل الطلاب
وإسناد المعلمين ورصد الدرجات. مبني كمنظومة **موازية** per-tenant بجداول جديدة
(`curriculum_*`) **لا تلمس** الجداول التشغيلية الموجودة (`grades`/`sections`/`subjects`)
المربوطة بـFK من `student_grades`/`attendances`/`students`.

> النطاق: الإعدادات والجداول والقوالب وواجهات الإدارة ومنطق الفلترة فقط.
> لا تُرحّل بيانات طلاب/معلمين/درجات فعلية، ولا يُعاد ربط أي سجل موجود.

## 1) الجداول (Migrations إضافية متوافقة)

ملف واحد: `database/migrations/2026_12_06_200000_create_curriculum_plan_tables.php`
(idempotent، قابل للتراجع، بدون `migrate:fresh`).

| الجدول | الدور |
|---|---|
| `academic_years` (موجودة) | + `is_active` / `is_closed`، وفك القيد الفريد العام على `name` لقيد مركّب `(tenant_id,name)` |
| `curriculum_terms` | الفصلان داخل عام (تواريخ اختيارية + is_active) |
| `curriculum_stages` | المراحل (ابتدائية/إعدادية/ثانوية) — `tenant_id NULL` = قالب مركزي |
| `curriculum_grades` | 12 صفًا افتراضياً مربوطة بمرحلة |
| `curriculum_tracks` | مسارات الثانوية (**علمي فقط — لا أدبي**) — يدوي |
| `curriculum_sections` | الشعب — يدوي |
| `curriculum_subjects` | دليل المواد المركزي (13 مفعّلة + 4 معطّلة) — `tenant_id NULL` = قالب |
| `curriculum_items` | ربط مادة↔صف↔فصل↔مسار↔عام + قيد فريد مركّب + `components_type` |
| `curriculum_components` | أجزاء المادة (multi) — يدوي فقط |
| `curriculum_templates` / `curriculum_template_items` | تعريف القالب المركزي |

**قواعد تصميمية:**
- كل صف له مواده المستقلة لكل فصل (لا وراثة بين الفصل الأول والثاني).
- درجات الفصل الأول والثاني تُخزّن منفصلة (عبر `term_id`).
- لا تُنشأ مسارات/شعب/مكونات تلقائياً.
- `tenant_id NULL` في `stages`/`grades`/`subjects` يُمثّل القالب المركزي.

## 2) القالب المركزي

مصدر الحقيقة: `app/Services/Curriculum/CurriculumTemplateDefinition.php` (مراحل/صفوف/مواد/فصول/بنود القالب).
يُستهلك من الـSeeders ومن خدمة التطبيق.

**Seeders** (ترتيب الاستدعاء):
```
StagesSeeder → GradesSeeder → SubjectsSeeder → CurriculumTemplateSeeder
```
- المراحل: ابتدائية(1-6)، إعدادية(7-9)، ثانوية(10-12). **الروضة ليست افتراضية**.
- المواد المفعّلة افتراضياً للصفوف 1-9 (7): القرآن، التربية الإسلامية، العربية، الإنجليزية، الرياضيات، العلوم، الاجتماعيات.
- المواد المفعّلة للثانوية (11): السابقة + الفيزياء، الكيمياء، الأحياء، الجغرافيا، التاريخ، المجتمع المدني.
- معطّلة افتراضياً (في السجل فقط): التربية الفنية، التربية البدنية، الحاسوب، السلوك.
- العام الدراسي الافتراضي يُحسب من التاريخ الحالي (`YYYY/YYYY`، يبدأ من أيلول).

لزرع القالب المركزي:
```bash
php artisan db:seed --class=StagesSeeder
php artisan db:seed --class=GradesSeeder
php artisan db:seed --class=SubjectsSeeder
php artisan db:seed --class=CurriculumTemplateSeeder
```

## 3) إنشاء مدرسة جديدة

داخل `DB::transaction` في `SchoolController::store`:
1. تُنشأ المدرسة.
2. يُطلق حدث `TenantCreated` → المستمع `ApplyCurriculumOnTenantCreated` يستدعي
   `ApplyCurriculumTemplateToSchool` (متزامن ضمن المعاملة).
3. يُنسخ من القالب: عام دراسي + فصلان + 3 مراحل + 12 صفًا + دليل المواد + بنود المنهج
   (لكل صف×فصل، فقط المواد المفعّلة افتراضياً).
4. أي فشل → **rollback كامل** (لا مدرسة بإعداد ناقص).
5. لا تُنشأ مسارات/شعب/مكونات.

الخدمة: `app/Services/Curriculum/ApplyCurriculumTemplateToSchool.php` — Idempotent:
- إعادة التطبيق **تضيف الناقص فقط**؛ لا تحذف، لا تستبدل، لا تلمس درجات/إسناد.
- تُنتج تقريراً بما أُضيف/تُخطّي لكل كيان.
- مزوّدة عبر `CurriculumServiceProvider` (سجلّ كـsingleton + ربط الحدث).

## 4) إعادة تطبيق القالب (مدير مركزي)

شاشة `/curriculum/apply` (دور `super_admin` فقط):
- تختار مدرسة ثم "إعادة تطبيق القالب".
- تعرض تقريراً (created/skipped) لكل كيان.
- آمنة: لا تحذف/تستبدل، تضيف الناقص فقط.

## 5) شاشات الإدارة (Livewire، مقيّدة بـtenant_id + صلاحيات خادمية)

| المسار | الشاشة |
|---|---|
| `/curriculum` | الفهرس |
| `/curriculum/years` | الأعوام الدراسية (إنشاء/تعديل/إغلاق/تعيين حالي) |
| `/curriculum/subjects` | دليل المواد (تفعيل/تعطيل/إضافة مادة مخصصة) |
| `/curriculum/items` | **الشاشة الرئيسية**: تخصيص مواد كل صف/فصل/مسار + toggle + مكونات multi |
| `/curriculum/cascade` | منتقي المواد المتدرج لإسناد المعلم |
| `/curriculum/apply` | إعادة تطبيق القالب (super_admin) |

كل الاستعلامات تمر عبر `BelongsToTenant` global scope (tenant_id من `TenantContext`).
التحقق من الصلاحيات في الخادم (Component/Controller)، لا في JS.

## 6) منطق Cascade (لإسناد المعلم وتسجيل الطالب)

الخدمة: `app/Services/Curriculum/CurriculumCascade.php`
- `subjectsFor(tenant, year, term, grade, track, includeInactive)` — يعرض فقط
  المواد الموجودة في `curriculum_items` المطابقة و`is_active=true`.
- `validateAssignment(...)` — **تحقق خادمي صارم**: يرفض أي إسناد لمادة غير مخصصة
  للـ(tenant, year, term, grade, track).
- `subjectsForStudent(...)` — مواد الطالب تُستنتج تلقائياً من `curriculum_items`
  المطابقة لصفه وفصله؛ لا تُطلب يدوياً.

التسلسل الإجباري: العام ← الفصل ← المرحلة ← الصف ← (الشعبة) ← المواد.

## 7) كيف تُعدّل مدرسة موادها

كل تعديل يتم من واجهة الإدارة **دون لمس الكود**:
- أضف/عطّل مادة من دليل المواد.
- في "المواد المقررة": اختر عام/فصل/صف/مسار → أضف مادة أو عطّلها.
- حوّل مادة إلى `multi` وأدخل أسماء المكوّنات ودرجاتها العظمى.
- أضف مسار "علمي" أو شعبة عند الحاجة (يدوي).
كل مدرسة تعدّل بياناتها بحرية دون التأثير على غيرها (عزل تام بـtenant_id).

## 8) الاختبارات

`tests/Feature/CurriculumPlanTest.php` — 10 سيناريوهات تغطي:
الإنشاء التلقائي، المواد المعطّلة، العزل بين المدارس، استقلال الفصلين، الـCascade،
رفض الإسناد غير المطابق، عدم إنشاء الروضة/المسارات/الشعب، Idempotence لإعادة التطبيق،
تراجع المعاملة عند الفشل، وعدم إنشاء المكونات تلقائياً.

```bash
php artisan test tests/Feature/CurriculumPlanTest.php
# أو
php vendor/bin/phpunit tests/Feature/CurriculumPlanTest.php --testdox
```

## التشغيل

```bash
# 1) ترحيل (إضافي فقط — بدون fresh)
php artisan migrate

# 2) زرع القالب المركزي
php artisan db:seed --class=StagesSeeder
php artisan db:seed --class=GradesSeeder
php artisan db:seed --class=SubjectsSeeder
php artisan db:seed --class=CurriculumTemplateSeeder

# 3) أي مدرسة جديدة تُنشأ بعدها ستحصل على المنهج تلقائياً.
```
