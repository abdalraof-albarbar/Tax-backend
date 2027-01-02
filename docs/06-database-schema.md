# 6. الجداول (حسب آخر تعديل)

الرسمة القديمة في [tax-erd.pdf](tax-erd.pdf) فيها `supervisors` و`inspectors` منفصلين. توا تغيّرت (شوف تحت).
كل الجداول فيها `created_at` و`updated_at`.

## القرار الأساسي
1. **جدول `users` واحد لتسجيل الدخول.** `role` تفرق: `admin` أو `supervisor` أو `inspector`.
2. **جدول `employees` واحد للمشرفين والمفتشين** بدل جدولين. فيه علاقة ذاتية:
   كل موظف عنده `supervisor_no` يأشّر على موظف ثاني في نفس الجدول.
3. الأدمن عنده صف في `users` بس، وما عندهش صف في `employees`.

```
employees
employee_no | supervisor_no | user_id
   E1       |  NULL         |  1      ← مشرف (users.role = supervisor)
   E2       |  E1           |  2      ← مفتش تحت E1
   E3       |  E1           |  3      ← مفتش تحت E1
```

## الجداول
| الجدول | المفتاح | الأعمدة | الروابط |
|---|---|---|---|
| users | `id` | name, email (unique), role (admin/supervisor/inspector), password | |
| regions | `region_id` | name (unique) | |
| employees | `employee_no` (نص) | title, photo_url? (مسار الملف في `storage/app/employee_photos`)، timestamps | user_id → users (unique)، region_id → regions، supervisor_no? → employees (نفس الجدول، set null) |
| activity_types | `activity_type_id` | name (unique) | قيمتين من البداية: `نشاط شركة` و`نشاط تجاري` (يتضافوا في الـ migration) |
| businesses | `tax_number` (نص) | name, is_active (boolean، الافتراضي `true`), location (geography، لازم) | region_id → regions، activity_type_id → activity_types |
| visits | `visit_id` | visit_date, status (ENUM `visit_status`), risk_level?, notes?, start_location? (geography), started_at?, rejection_reason?, deleted_at? | tax_number → businesses، employee_no? → employees (المفتش)، supervisor_no → employees (المشرف) |
| reports | `report_id` | report_time, qr_code (unique) | visit_id → visits (unique) |
| report_photos | `photo_id` | photo_url, deleted_at (soft delete من المشرف، ومسح الأدمن نهائي) | report_id → reports (cascade) |
| report_documents | `document_id` | document_url, deleted_at (soft delete من المشرف، ومسح الأدمن نهائي) | report_id → reports (cascade) |
| questions | `question_id` | text, type (ENUM `question_type`), options? (jsonb), is_required (الافتراضي `false`), position, is_active (الافتراضي `true`) | activity_type_id → activity_types |
| visit_questions | `visit_question_id` | text, type, options?, is_required, position, answer?, answered_at? | visit_id → visits، question_id? → questions |
| notifications | `id` (uuid) | type, data (JSON), read_at? | notifiable_id → users (بدون FK، جدول Laravel الجاهز) |
| device_tokens | `device_token_id` | token (unique) | user_id → users (cascade)، personal_access_token_id → personal_access_tokens (unique، cascade) |
| jobs، failed_jobs | `id` | جداول Laravel الجاهزة: الشغل اللي يستنى الـ worker، واللي فشل ومعاه السبب | |

`?` = nullable.

**زيارة مفتوحة وحدة لكل محل:** الـ index `visits_one_open_per_business` يمنع زيارتين مفتوحين لنفس `tax_number`. "مفتوحة" يعني مش `submitted` ولا `cancelled` ولا ممسوحة. الكود يتأكد قبل، والـ index يحمي لو جوا طلبين في نفس اللحظة. الشرح في [38-unique-index.md](38-unique-index.md).

## أسئلة الزيارة
- `questions` هو **القالب**: أسئلة كل نوع نشاط. السؤال يتوقف بـ `is_active = false` وما ينمسحش.
- `visit_questions` فيه **نسخة** من الأسئلة لكل زيارة، ومعاها جواب المفتش. النسخ يخلي الزيارة القديمة بنصها لو القالب تبدل بعدها.
- `question_type`: `yes_no` أو `text` أو `number` أو `choice`. و`options` لنوع `choice` بس، مثلاً `["جيد", "سيئ"]`.
- `question_id` فاضي معناها المشرف كتب السؤال للزيارة هاذي بس.
- `unique (visit_id, question_id)`: سؤال القالب ما يتنسخش مرتين لنفس الزيارة. والأسئلة اللي `question_id` متاعها فاضي ما يمنعهاش.
- الأدمن يدير القالب من روابط `questions` في [03-routes.md](03-routes.md). الأسئلة تتنسخ لما تنضاف الزيارة، والمشرف يعدلها قبل البداية. المفتش يجاوب والزيارة `started` من روابط `/api/flutter/visits/{visit}/questions`.

## ترتيب الملفات
```
users (2014) → regions (2026_11_12) → employees (2026_11_22) → businesses
→ visits → reports → report_photos → report_documents → activity_types (2026_12_14)
→ questions → visit_questions (2026_12_26)
→ notifications (2026_12_28) → device_tokens → jobs → failed_jobs (2026_12_29)
```

## أسماء الأعمدة: كلها حروف صغيرة
PostgreSQL يفرّق بين `employee_No` و`employee_no` (لأن Laravel يحط الأسماء بين علامات تنصيص).
عشان هذا كل الأعمدة بحروف صغيرة و `_`، مثلاً `employee_no` و`supervisor_no`.

## اللي الداتا بيس ما تقدرش تتأكد منه
- `visits.employee_no` و`visits.supervisor_no` يقبلوا أي موظف، والداتا بيس ما تتأكدش أن الأول **مفتش** والثاني **مشرف**.
- `employees.supervisor_no` يقبل أي موظف، وما تتأكدش أنه **مشرف**.

السبب أن `role` في `users` مش في `employees`. التحقق منه يصير في الكود (validation)،
أو في الداتا بيس بـ composite FK (شوف [07-foreign-keys-postgis.md](07-foreign-keys-postgis.md)).

## ليش المفاتيح بأسماء (region_id...) مش `id`؟
عشان تطابق الـ ERD، ويكون واضح في الـ FK شن يقصد. الثمن: لازم تكتب اسم المفتاح في
الموديل (`$primaryKey`) وفي العلاقات.
