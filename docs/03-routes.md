# 3. الـ Routes (الـ API متاعنا)

آخر تحديث: 2026-12-06. يوصف الكود الحالي في `routes/` و`UserController` والـ controllers.

## 1. التقسيم

| التطبيق | مين يستعمله | الملف | بداية الرابط |
|---|---|---|---|
| Flutter | المفتشين | `routes/flutter.php` | `/api/flutter` |
| React | المشرفين والأدمن | `routes/react.php` | `/api/react` |

الربط في `app/Providers/RouteServiceProvider.php`:
```php
Route::middleware('api')->prefix('api/flutter')
    ->group(base_path('routes/flutter.php'));

Route::middleware('api')->prefix('api/react')
    ->group(base_path('routes/react.php'));
```
- `prefix`: الكلمة اللي تنزاد قدام كل رابط في الملف.
- `middleware('api')`: بدون session ولا cookies، ومعاه حد 60 طلب في الدقيقة.

## 2. الـ Headers (مهمة)

| Header | القيمة | متى |
|---|---|---|
| `Accept` | `application/json` | اختياري: السيرفر يفرضه على `api/*` |
| `Content-Type` | `application/json` | لو فيه body |
| `Authorization` | `Bearer <access_token>` | كل الروابط ما عدا `login` |

> `ForceJsonResponse` تخلي كل ردود `api/*` JSON حتى بدون الـ header.
> شوف [المشكلة 012](../problems/012-api-without-accept-header.md) (محلولة).

## 3. كل الروابط

| Method | الرابط | مين | الدالة |
|---|---|---|---|
| POST | `/api/flutter/login` | الكل (يقبل المفتش بس) | `loginInspector` |
| POST | `/api/flutter/logout` | أي مسجّل | `logout` |
| GET | `/api/flutter/me` | مفتش | `me` |
| PUT | `/api/flutter/me/password` | مفتش | `changePassword` |
| PUT | `/api/react/me/password` | مشرف، أدمن | `changePassword` |
| GET | `/api/flutter/visits` | مفتش (زياراته بس) | `InspectorVisitController@index` |
| GET | `/api/flutter/visits/{visit}` | مفتش (زيارته بس) | `show` |
| POST | `/api/flutter/visits/{visit}/start` | مفتش (زيارته بس) | `start` |
| POST | `/api/flutter/visits/{visit}/request-review` | مفتش (زيارته بس) | `requestReview` |
| POST | `/api/flutter/visits/{visit}/resume` | مفتش (زيارته بس) | `resume` |
| GET | `/api/flutter/visits/{visit}/questions` | مفتش (زيارته بس) | `InspectorQuestionAnswerController@index` |
| PATCH | `/api/flutter/visits/{visit}/questions` | مفتش (زيارته بس) | `InspectorQuestionAnswerController@saveAnswers` |
| GET | `/api/flutter/visits/{visit}/report` | مفتش (زيارته بس) | `report` |
| POST | `/api/flutter/visits/{visit}/report` | مفتش (زيارته بس) | `storeReport` |
| POST | `/api/flutter/visits/{visit}/report/photos` | مفتش (زيارته بس) | `addPhoto` |
| POST | `/api/flutter/visits/{visit}/report/documents` | مفتش (زيارته بس) | `addDocument` |
| GET | `/api/flutter/visits/{visit}/report/photos/{id}/file` | مفتش (زيارته بس) | `photoFile` (الصورة نفسها) |
| GET | `/api/flutter/visits/{visit}/report/documents/{id}/file` | مفتش (زيارته بس) | `documentFile` (الوثيقة نفسها) |
| GET | `/api/flutter/notifications` | مفتش | `NotificationController@index` |
| POST | `/api/flutter/notifications/read` | مفتش | `NotificationController@markAllRead` |
| GET | `/api/flutter/me/photo` | مفتش | `EmployeePhotoController@mine` (صورته هو) |
| GET | `/api/flutter/abdo` | أي مسجّل (تجريبي) | closure تجريبي، يرجّع `Hello, abdo!` (اتصلح، [019](../problems/019-flutter-abdo-route-500.md)) |
| POST | `/api/react/login` | الكل (يقبل المشرف والأدمن) | `loginSupervisor` |
| POST | `/api/react/logout` | مشرف، أدمن | `logout` |
| GET | `/api/react/me` | مشرف، أدمن | `me` |
| GET | `/api/react/users` | مشرف (المفتشين بس)، أدمن | `index` |
| GET | `/api/react/users/{id}` | مشرف (مفتش بس)، أدمن | `show` |
| POST | `/api/react/registerInspector` | أدمن | `registerInspector` |
| POST | `/api/react/registerSupervisor` | أدمن | `registerSupervisor` |
| PUT/PATCH | `/api/react/users/{id}` | أدمن | `update` |
| DELETE | `/api/react/users/{id}` | أدمن | `destroy` |

### موارد باقي الجداول (React فقط)
**المشرف ومفتشينه:** في `users` و`employees` المشرف يشوف المفتشين التابعين له بس. مستخدم مش من مفتشينه: **403**، وموظف مش من مفتشينه: **404**. مشرف بدون سجل موظف: **403**. ومفتش بدون سجل موظف أو بدون `supervisor_no` ما يشوفه إلا الأدمن.

**الموظفين (`employees`)**: المشرف يشوف بس، والتعديل للأدمن (زي المستخدمين):

| Method | الرابط | مين | الدالة |
|---|---|---|---|
| GET | `/api/react/employees` | مشرف، أدمن | `index` |
| GET | `/api/react/employees/{employee}` | مشرف، أدمن | `show` |
| POST | `/api/react/employees` | أدمن | `store` |
| PUT/PATCH | `/api/react/employees/{employee}` | أدمن | `update` |
| DELETE | `/api/react/employees/{employee}` | أدمن | `destroy` |
| POST | `/api/react/employees/{employee}/photo` | أدمن | `EmployeePhotoController::store` |
| GET | `/api/react/employees/{employee}/photo` | مشرف، أدمن | `EmployeePhotoController::show` |
| GET | `/api/react/me/photo` | مشرف، أدمن | `EmployeePhotoController::mine` |

**صورة الموظف**: `POST` بـ multipart، الحقل `photo` (jpg أو jpeg أو png، حتى 5MB). يرجّع الموظف (**200**)، ولو عنده صورة قديمة تتبدل وينمسح ملفها. `GET` يرجّع الصورة نفسها، بنفس صلاحيات `show`: مفتش مشرف ثاني **404**، وموظف بدون صورة **404**. `photo_url` مسار داخلي، **مش رابط**، وما ينقبلش كنص في `store` و`update` (لو انبعت يتجاهله السيرفر). مسح الموظف يمسح صورته.

**صورتي (`GET /me/photo`)**: المفتش والمشرف يشوفوا صورتهم هما، بدون رقم في الرابط. الرد الصورة نفسها (مش JSON)، والتوكن لازم يكون في الـ header. **404** `File not found` لو ما عنداش صورة، و**404** `This account has no employee record` لو الحساب ما عنداش سجل موظف (زي الأدمن). الرفع للأدمن بس.

**الزيارات (`visits`) والمشرف**: الأدمن يشوف ويعدّل **كل** الزيارات. المشرف يشوف ويضيف ويعدّل ويلغي **الزيارات اللي هو صاحبها بس** (`visits.supervisor_no` = رقم موظفه)، حتى لو مازال ما تعينلهاش مفتش، وحتى لو المفتش انتقل لمشرف ثاني. زيارة مشرف ثاني: **404**. وعند الإنشاء `employee_no` لازم يكون مفتش شغال تابع له (غير كده **422**). مشرف بدون سجل موظف: **403**. نفس القاعدة على `reports` و`report-photos` و`report-documents`: المشرف يشوف تقارير (وصور ووثائق) زياراته بس (غيرها **404**). القاعدة مكتوبة مرة وحدة في `scopeVisibleTo` في الـ Models (`Visit` ثم `Report` ثم `ReportPhoto` و`ReportDocument`).

**باقي الجداول**: `regions` و`activity-types` و`businesses` و`visits` و`reports` و`report-photos` و`report-documents`. الأدمن يعمل **كل شي**، والمشرف **يقرا بس** (`index` و`show`)، إلا مسح `report-photos` و`report-documents`، وإلا الزيارات (تحت الجدول):

| Method | الرابط (مثال `regions`) | مين | الدالة |
|---|---|---|---|
| GET | `/api/react/regions` | مشرف، أدمن | `index` |
| POST | `/api/react/regions` | أدمن | `store` |
| GET | `/api/react/regions/{region}` | مشرف، أدمن | `show` |
| PUT/PATCH | `/api/react/regions/{region}` | أدمن | `update` |
| DELETE | `/api/react/regions/{region}` | أدمن | `destroy` |

- الدوال اتكتبت في: `Business` و`Employee` و`Region` و`Report` و`ReportPhoto` و`ReportDocument` و`Visit`.
- أسماء الحقول في `validate` اتصلحت لتطابق الأعمدة، وانضاف `$fillable` للـ Models ([018](../problems/018-crud-validation-not-matching-schema.md)). جُربت على SQLite؛ `Report::store` (PostGIS) ما اتجربتش. الشرح بالرسم في [27-crud-controllers.html](27-crud-controllers.html).
- الحذف بدل 500 (الـ FK) يرجّع **409** برسالة: منطقة فيها موظفين أو محلات (`This region still has employees or businesses`)، محل عنده زيارات (`This business still has visits`)، موظف عنده زيارات أو مرؤوسين، أو مشرف صاحب زيارات (`This employee still has visits or subordinates`). الزيارات الممسوحة (soft delete) تنحسب حتى هي.
- اسم المنطقة فريد: تكرار الاسم في `store` أو `update` **422** (في `update` تقدر تحفظ المنطقة باسمها الحالي).
- ما اتربطوش في `flutter.php` لأن المفتش صلاحياته محدودة: ينضاف له بس اللي يحتاجه، رابط برابط، مع `role:inspector`.
- **صلاحيات المشرف** (2026-12-22): يقرا كل الجداول، ويضيف الزيارات ويعدلها ويلغيها، ويقبل التقرير أو يرجعه، ويمسح صور ووثائق التقرير. أي إضافة أو تعديل أو مسح ثاني يرجّعله **403**.
- **مسح الزيارة** (`DELETE /visits/{visit}`): للأدمن بس، والمشرف ياخذ **403**. ينفع في كل الحالات ما عدا `review_requested` و`submitted`: **409** `A visit under review or approved cannot be deleted`. ونفس الشي مسح التقرير (`DELETE /reports/{report}`): **409** `A report under review or approved cannot be deleted`.
- **تعيين المفتش** (`POST /visits/{visit}/assign`، الـ body: `{"employee_no": "E-101"}`): المشرف صاحب الزيارة أو الأدمن. من `scheduled` بس، وترجع **200** بالزيارة وحالتها `assigned`. لازم مفتش حسابه شغال وتابع لمشرف الزيارة، غير كذا **422**. من أي حالة ثانية **409** `Only a scheduled visit can be assigned`: المفتش يتعين مرة وحدة.
- **إلغاء الزيارة** (`POST /visits/{visit}/cancel`، بدون body): المشرف صاحب الزيارة أو الأدمن. من `scheduled` أو `assigned` أو `started`، وترجع **200** بالزيارة وحالتها `cancelled`. من أي حالة ثانية **409** `This visit can no longer be cancelled`. الزيارة تقعد في القائمة، والمحل يولي يقبل زيارة جديدة.
- **قبول التقرير** (`POST /visits/{visit}/approve`، بدون body): المشرف صاحب الزيارة أو الأدمن. من `review_requested` بس، وتولي `submitted`، وهذي النهاية. من حالة ثانية **409**.
- **إرجاع التقرير** (`POST /visits/{visit}/reject`، الـ body: `{"reason": "الصورة مش واضحة"}`): من `review_requested` بس، وتولي `not_correct`. السبب لازم، لحد 1000 حرف (**422**)، ويتسجل في `rejection_reason` ويشوفه المفتش.
- **التقرير ما عندهش `status`** (2026-12-23): حالة الزيارة تكفي، لأن كل زيارة عندها تقرير واحد. و`PATCH /reports/{report}` تشال (**405**).
- **مسح الصور والوثائق** (`DELETE /report-photos/{id}` و`DELETE /report-documents/{id}`): المشرف (زيارته بس، غيرها **404**) والأدمن. المفتش ما عنداش رابط مسح. الرد **204**، ولو الزيارة `submitted`: **409** `An approved report keeps its photos and documents`. لو الأدمن نقلها لتقرير ثاني (`report_id`) في نفس لحظة المسح، ما تنمسحش: **404**.
  - **مسح المشرف** soft delete (`deleted_at`) والملف يقعد. بعده المشرف والمفتش ما يشوفوهاش (**404**)، والأدمن يشوفها في القائمة و`show` و`file`، و`deleted_at` فيه تاريخ المسح.
  - **مسح الأدمن** نهائي: الصف والملف، وما فيش رجعة. ويمسح حتى اللي المشرف مسحها soft delete، ولو الزيارة `submitted`.
  - مسح التقرير (`DELETE /reports/{report}`، أدمن بس) نهائي، وتنمسح معاه صوره ووثائقه وملفاتهم.
- الصور والوثائق نفسها: `GET /api/react/report-photos/{id}/file` و`GET /api/react/report-documents/{id}/file`، بنفس `visibleTo` متاع `show` (صورة مفتش مشرف ثاني **404**). ما فيش رابط `/storage/...` عام ([021](../problems/021-report-files-public.md)).

ما فيش routes ثانية: `routes/api.php` و`routes/web.php` وصفحات blade انحذفوا، لأن Flutter وReact بس يستعملوا السيرفر. `GET /` و`GET /api` يرجعوا **404**.
مجموعة `role:inspector` في `flutter.php` فيها `/me` بس، وتنحط فيها روابط الزيارات والتقارير. المفتش يوصل لـ `/me` (200) ويشوف روحه، ولكل `api/react/*` ياخذ 403 (مقصود).

## أرقام فقط في الروابط
في `app/Providers/RouteServiceProvider.php` داخل `boot()`:
```php
foreach (['user', 'region', 'visit', 'report', 'report_photo',
          'report_document', 'activity_type', 'question', 'visit_question'] as $param) {
    Route::pattern($param, '[0-9]{1,18}');
}
```
- القيمة اللي مش رقم ما تطابقش الرابط، فيرجع **404** قبل ما يوصل للداتا بيس (بدل 500 من PostgreSQL).
- الاسم هو اللي بين `{}` في الرابط: `report-photos` ← `{report_photo}`.
- `business` و`employee` مش في القائمة: مفاتيحهم نص (`tax_number` و`employee_no`).
- لو ضفت resource جديد مفتاحه رقم، زيده في القائمة. ([015](../problems/015-non-numeric-user-id.md))

## زيارات المفتش (Flutter)
- كل استعلام يبدا من سجل الموظف متاع صاحب التوكن (`user->employee->visits()`)، فزيارة مفتش ثاني ترجّع **404**.
- حساب مفتش بدون سجل في `employees` يرجّع **403**.
- القائمة 20 في الصفحة، الأحدث أولاً، ومع كل زيارة المحل و`report` (رقمه) أو `null`.
- القائمة وتفاصيل الزيارة فيهم موقع المحل (`business.latitude` و`business.longitude`) و`start_radius_meters` (مسافة البدء بالمتر)، باش التطبيق يرسم المحل والدائرة على الخريطة. المسافة مكتوبة في مكان واحد: `Visit::START_RADIUS_METERS`، و`start` يفحص بنفس الرقم.
- `POST /visits/{visit}/start` يبدأ الزيارة: الـ body فيه `latitude` (بين -90 و90) و`longitude` (بين -180 و180). من `assigned` بس، والحالة تولي `started`، ويتسجل `start_location` و`started_at`. الرد **200** بالزيارة.
  - زيارة مفتش ثاني **404**؛ أرقام غلط أو ناقصة **422**؛ قبل يوم الزيارة **409** `This visit cannot be started before its date` (اليوم بتوقيت ليبيا، لأن السيرفر على UTC)؛ من أي حالة ثانية **409** `Only an assigned visit can be started`.
  - المفتش لازم يكون على **50 متر أو أقل** من موقع المحل: أبعد من هكي **422** `You must be within 50 meters of the business to start the visit`، والزيارة تقعد `assigned`. المسافة تحسبها الداتا بيس (`ST_DWithin`).
- مكان بداية الزيارة ما يرجعش لتطبيق المفتش. المشرف يشوفه في `react`، وقبل البداية يكون `null`.
- `/visits/{visit}/report` يرجّع التقرير كامل (الصور والوثائق). التطبيق **ما يحتاجش** رقم التقرير: رقم الزيارة يكفي لأن كل زيارة عندها تقرير واحد بالكثير.
- زيارة بدون تقرير: **404** `This visit has no report yet`.
- `POST /visits/{visit}/report` يضيف تقرير لزيارة المفتش بس، والزيارة لازم تكون `started`. الـ body فيه `report_time` (تاريخ صالح) و`qr_code` (نص فريد أقصاه 255). `visit_id` يجي من الزيارة في الرابط. الموقع ما عادش في التقرير (2026-12-23): يتسجل وقت `start`.
- الرد **201** بالتقرير. زيارة مفتش ثاني أو مش موجودة: **404**؛ زيارة مش `started`: **409** `This visit is not started`؛ زيارة عندها تقرير من قبل: **409** `This visit already has a report`؛ بيانات غير صالحة أو `qr_code` مكرر: **422**.

### إجراءات المفتش على تقريره
- كلها تبدأ من زياراته هو (`user->employee->visits()`): زيارة مفتش ثاني **404**، وزيارة ما عندها تقرير **404** `This visit has no report yet`.
- `PATCH /visits/{visit}` **تشال** (2026-12-22): كان يكتب `مجدولة` و`مكتملة`، والـ `ENUM` الجديد ما يقبلهمش. المفتش يغيّر الحالة بـ `start` و`request-review` و`resume`.
- `POST /visits/{visit}/report/photos` (multipart، الحقل `photo`: jpg أو jpeg أو png، حتى 5MB) و`/documents` (الحقل `document`: pdf أو jpg أو jpeg أو png، حتى 5MB). الرد **201** والمسار يتحفظ في `photo_url` أو `document_url`. الزيارة لازم تكون `started`، غير كذا **409** والملف ما يتخزنش.
- الحالة تتفحص **وقت الحفظ**: صف الزيارة يتقفل (`lockForUpdate`) لين يكمل الحفظ، فلو المشرف يلغي في نفس اللحظة يستنى.
- المفتش يزيد صور ووثائق بس، وما يمسحش: المسح للمشرف والأدمن من `/api/react`.
- `POST /visits/{visit}/request-review` (بدون body): من `started` لـ `review_requested`. لازم فيه تقرير: **409** `This visit has no report yet`. ولازم كل سؤال إجباري عنده جواب: **409** `Answer all the required questions first`. بعدها ما يقدرش يزيد، والمشرف ما يقدرش يلغي.
- `POST /visits/{visit}/resume` (بدون body): من `not_correct` لـ `started`، باش يصلح التقرير ويطلب المراجعة من جديد. السبب يقعد في `rejection_reason`.
- `photo_url` و`document_url` مسار داخلي على السيرفر، **مش رابط**. الملف نفسه ينفتح بـ `GET /visits/{visit}/report/photos/{photo_id}/file` (أو `/documents/{document_id}/file`) مع نفس الـ `Authorization: Bearer`. صورة أو وثيقة مش من تقرير الزيارة هذي: **404** ([021](../problems/021-report-files-public.md)).

### زيارات المشرف والأدمن (`/api/react/visits`)
- **الحالات** (`visit_status` ENUM): `scheduled`، `assigned`، `started`، `review_requested`، `not_correct`، `submitted`، `cancelled`. السيرفر يحطها، ولو تبعت `status` ترجع **422**.
- `store`: `visit_date` تاريخ، `tax_number` محل موجود، `risk_level` اختياري، و`notes` (ملاحظات) اختياري، و`employee_no` اختياري.
  - `risk_level` و`notes`: نص لحد **255 حرف**، أطول من كذا **422**.
  - بدون `employee_no` الحالة `scheduled`، وبيه `assigned`. لازم يكون **مفتش حسابه شغال** وتابع لنفس المشرف، ورقمه يتبعت **نص** (`"77"` مش `77`)، غير كذا **422**.
  - `supervisor_no`: المشرف ما يبعتاش (يتسجل رقمه)، والأدمن لازم يبعته.
  - المحل اللي عنده زيارة مفتوحة (مش `submitted` ولا `cancelled`) ما تنضافلاش وحدة ثانية: **422** `This business already has an open visit`. ولو جوا طلبين لنفس المحل في نفس اللحظة، الـ index `visits_one_open_per_business` يقبل واحد، والثاني ياخذ نفس الـ **422** (في `store` و`update`).
- `update`: `visit_date` و`tax_number` و`risk_level` و`notes` بس، والزيارة `scheduled` أو `assigned`. بعدها **409** `This visit can no longer be edited`. صف الزيارة يتقفل (`lockForUpdate`) لين يكمل الحفظ، فلو المفتش ضغط `start` في نفس اللحظة، واحد منهم يستنى الثاني. لو المحل تبدل ونوعه غير النوع اللي انتسخت منه أسئلة الزيارة، أسئلة القالب تتبدل بأسئلة النوع الجديد، وأسئلة المشرف تقعد. ولو الزيارة ما فيهاش ولا سؤال من القالب، تاخذ أسئلة المحل الجديد. المفتش ما يتبدلش (`employee_no` ترجع **422**): لو غلط، المشرف يلغي الزيارة ويضيف وحدة جديدة.
- `show`: الزيارة مع المحل والمفتش والمشرف والتقرير (رقمه)، و`latitude` و`longitude` متاع بداية الزيارة.
- `destroy` (أدمن بس): **204**، إلا لو الزيارة `review_requested` أو `submitted`: **409**. المسح soft delete: الصف يقعد في الجدول و`deleted_at` فيه التاريخ، وما عادش يطلع في أي قائمة.

## 4. طبقات الحماية

```
request
  │ throttle        too many requests?        → 429
  │ auth:sanctum    valid token?              → 401
  │ role:...        right role and active?    → 403 "Forbidden"
  │ Policy          allowed on THIS account?  → 403 "This action is unauthorized."
  ▼
controller
```

## 5. تسجيل الدخول والخروج

### `POST /api/flutter/login` و `POST /api/react/login`
```json
{ "email": "admin@example.com", "password": "********" }
```
**200**
```json
{
  "access_token": "1|xxxxxxxx",
  "token_type": "Bearer",
  "user": {
    "id": 1, "name": "Admin", "email": "admin@example.com", "role": "admin",
    "is_active": true, "must_change_password": true,
    "last_login_at": "2026-11-30T19:41:37.000000Z",
    "created_at": "...", "updated_at": "..."
  },
  "message": "Login successful"
}
```
| الخطأ | الرد |
|---|---|
| حقل ناقص | 422 |
| إيميل أو كلمة سر غلط | 401 `Invalid login credentials` |
| الحساب موقوف | 403 `Account disabled` |
| الدور مش لهذا التطبيق | 403 `Not allowed in this app` |
| أكثر من 5 محاولات في الدقيقة | 429 `Too Many Attempts.` مع `Retry-After` |

- حد الـ 5 محاولات **لكل IP**، ويحسب الناجحة والفاشلة، و**مشترك** بين الرابطين.
- الإيميل المش موجود وكلمة السر الغلط ياخذوا **نفس الرد ونفس الوقت تقريباً**: لو المستخدم مش موجود، الكود يدير `Hash::make` (نفس الشغل البطيء)، باش الوقت ما يبيّنش أي إيميلات مسجّلة ([017](../problems/017-login-timing-reveals-email.md)).
- **توكن واحد لكل تطبيق**: دخول جديد يمسح التوكن القديم لنفس التطبيق.
- الإيميل **يفرّق بين الحروف الكبيرة والصغيرة** (مقصود، شوف [013](../problems/013-email-case-sensitive.md)).
- التوكن **ما ينتهيش** بالوقت (`expiration => null`).

### `POST .../logout`
بدون body. يمسح **التوكن الحالي** بس.
```json
{ "message": "Logged out successfully" }
```

### `GET .../me`
"مين أنا؟": يرجّع بيانات **صاحب التوكن**. بدون body وبدون `{id}`.
التطبيق يناديه لما يتفتح ومعاه توكن محفوظ.

**200**
```json
{
  "id": 1, "name": "Admin", "email": "admin@example.com", "role": "admin",
  "is_active": true, "must_change_password": true,
  "last_login_at": "2026-11-30 19:41:37",
  "created_at": "...", "updated_at": "..."
}
```
| الرد | متى | شن يدير التطبيق |
|---|---|---|
| 200 | التوكن صالح | يفتح الصفحة الرئيسية |
| 401 | بدون توكن، أو توكن غلط أو ممسوح | يمسح التوكن ويرجع للـ login |
| 403 | الحساب موقوف، أو التوكن لتطبيق ثاني | يمسح التوكن ويبيّن رسالة |

لو ما فيش إنترنت، التطبيق **ما يمسحش** التوكن.

## 6. المستخدمين (React)

### `GET /api/react/users?page=2`
20 في الصفحة، مرتبين بالـ `id`. المشرف يرجعله **مفتشينه بس** (`employees.supervisor_no` = رقم موظفه).
```json
{
  "current_page": 1,
  "data": [ { "id": 2, "name": "...", "email": "...", "role": "inspector" } ],
  "last_page": 3,
  "per_page": 20,
  "total": 45,
  "next_page_url": "...?page=2",
  "prev_page_url": null
}
```
فيه حقول ثانية: `from` و`to` و`path` و`links` و`first_page_url` و`last_page_url`.

### `GET /api/react/users/{id}`
**200** حساب واحد. الأخطاء: 403 (مشرف يطلب مشرف أو أدمن)، 404.

> الـ `{id}` اللي مش رقم (`abc`) يرجّع **404** (شوف قسم «أرقام فقط في الروابط»).

`last_login_at` هنا شكلها `"2026-11-30 19:41:37"`، وفي رد الـ login شكلها ISO.

### `POST /api/react/registerInspector` و `registerSupervisor`
| الحقل | القاعدة |
|---|---|
| `name` | مطلوب، نص، أقصاه 255 |
| `email` | مطلوب، إيميل، أقصاه 255، مش مكرر |
| `password` | مطلوب، 8 حروف على الأقل |

الـ `role` **يحدده الرابط**. لو بعثت `role` في الـ body يتجاهله.

**201**
```json
{ "id": 5, "name": "...", "email": "...", "role": "inspector", "created_at": "...", "updated_at": "..." }
```
الأخطاء: 403 (مش أدمن)، 422.

### `PATCH /api/react/users/{id}`
كل الحقول اختيارية. تبعث اللي تبي تغيّره بس.

| الحقل | القاعدة |
|---|---|
| `name` | نص، أقصاه 255 |
| `email` | إيميل، مش مكرر (إلا صاحب الحساب) |
| `password` | 8 حروف على الأقل |
| `is_active` | `true` / `false` / `1` / `0` |
| `must_change_password` | `true` / `false` / `1` / `0` |
| `role` | **ممنوع** (422) |

- **200** الحساب بعد التعديل.
- تغيير كلمة السر أو إيقاف الحساب **يمسح كل توكناته** (حتى توكن الأدمن لو غيّر كلمة سره).
- كلمة السر اللي يحطها الأدمن لحد ثاني **مؤقتة**: `must_change_password` تولي `true` من روحها.
- الأدمن ما يقدرش يوقّف روحه: 403 `You cannot disable your own account`.
- الأخطاء: 403، 404، 422.

### `PUT /api/react/me/password` و`PUT /api/flutter/me/password`
صاحب التوكن يغير كلمة سره (2026-12-28):
```json
{ "current_password": "...", "password": "...", "password_confirmation": "..." }
```
- **200** `Password changed`، و`must_change_password` تولي `false`. نفس التوكن يقعد شغال، وأي توكن ثاني لنفس الحساب ينمسح (الجهاز الثاني ياخذ **401**).
- **422**: القديمة غلط، أو الجديدة أقل من 8 حروف، أو التأكيد مختلف، أو الجديدة نفس القديمة.
- **429**: أكثر من 5 محاولات في الدقيقة.

**الفرض (`password.changed`)**: المفتش والمشرف اللي `must_change_password` عندهم `true` كل روابطهم ترجع **403** `You must change your password first`، ما عدا `login` و`me` و`me/password` و`logout`. الأدمن مش مفروض عليه توا. التطبيق يعرف من `user.must_change_password` في رد `login` أو من `me`، ويفتح شاشة تغيير كلمة السر.

أي رابط جديد للمفتش أو المشرف ينحط في المجموعة اللي فيها `password.changed`.

### `DELETE /api/react/users/{id}`
**204** بدون body، ويمسح توكناته. الأدمن ما يمسحش روحه (403). الأخطاء: 403، 404.

> لو المستخدم مربوط بصف في `employees` **ما ينمسحش**: 403 مع رسالة، والبديل توقيفه (`is_active: false`).
> شوف [المشكلة 014](../problems/014-delete-user-with-employee.md) (محلولة).

## 7. شكل الأخطاء
```json
{ "message": "The email has already been taken.",
  "errors": { "email": ["The email has already been taken."] } }
```
`errors` تجي مع 422 بس. باقي الأخطاء فيها `message`.

## 8. أول أدمن
ما فيش رابط يعمل أدمن. أول واحد ينعمل من `tinker`:
```powershell
php artisan tinker
```
```php
$u = new App\Models\User(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'choose-a-password']);
$u->role = 'admin';
$u->save();
```
> ⚠️ `.env` يأشر على داتا بيس السيرفر، فالأمر هذا **يكتب فيها**.

## 9. لسه ما اندارش
| الحاجة | الملاحظة |
|---|---|
| انتهاء صلاحية التوكن | `config/sanctum.php` |
| المشرف يشوف مفتشينه بس | اتنفذ (2026-12-21) بـ `Employee::scopeVisibleTo` |

## 10. أوامر تنفع
```powershell
php artisan route:list -v
```
`Route::apiResource('users', ...)` يولّد روابط `index` و`store` و`show` و`update` و`destroy`، و`only([...])` تختار منها.


**أنواع النشاط (`activity-types`)**: جدول مستقل، الاسم `unique` (**422** لو مكرر). حذف نوع مستعمل في بيزنس يرجّع **409** `This activity type still has businesses`، ولو عنده أسئلة **409** `This activity type still has questions`. البيزنس توا يستقبل `activity_type_id` (رقم) بدل `activity_type` (نص)، والرد فيه `activity_type` (الاسم) في `index` و`show`. القائمة من `GET /api/react/activity-types`.

**أسئلة القالب (`questions`)**: أسئلة كل نوع نشاط. الجدول مشروح في [06-database-schema.md](06-database-schema.md).

| Method | الرابط | مين | الدالة |
|---|---|---|---|
| GET | `/api/react/activity-types/{activity_type}/questions` | مشرف، أدمن | `QuestionController::index` |
| POST | `/api/react/activity-types/{activity_type}/questions` | أدمن | `QuestionController::store` |
| PATCH | `/api/react/questions/{question}` | أدمن | `QuestionController::update` |

- **الإضافة**: `text` (لحد 1000 حرف) و`type` و`is_required` و`position` (من 1 لـ 1000) لازمين. الرد **201**. مثال: `{"text": "حالة المحل؟", "type": "choice", "options": ["جيد", "سيئ"], "is_required": true, "position": 1}`.
- **`options`**: لازم مع `choice` (قائمة فيها خيارين على الأقل، بدون تكرار)، وممنوع مع الأنواع الثانية: **422**.
- **التعديل**: ابعت اللي يتبدل بس.
- **تغيير `type`**: لو النوع الجديد `choice`، ابعت معاه `options`. لو كان `choice` وولى نوع ثاني، `options` القديمة تنمسح بروحها. الزيارات اللي تنسخت لها الأسئلة من قبل ما تتأثرش.
- **التوقيف**: `{"is_active": false}`. ما فيش `DELETE` (**405**)، والسؤال الموقوف يقعد في القائمة.
- القائمة 50 في الصفحة، مرتبة بـ `position`.

**أسئلة الزيارة (`visit_questions`)**: لما تنضاف زيارة، الأسئلة الشغالة متاع نوع المحل تتنسخ لها في نفس الـ transaction: يا الزيارة وأسئلتها، يا ولا شي. الزيارات اللي قبل 2026-12-27 ما عندهاش أسئلة، والمشرف يقدر يضيفلها.

| Method | الرابط | مين | الدالة |
|---|---|---|---|
| GET | `/api/react/visits/{visit}/questions` | مشرف، أدمن | `VisitQuestionController::index` |
| POST | `/api/react/visits/{visit}/questions` | مشرف، أدمن | `VisitQuestionController::store` |
| PATCH | `/api/react/visits/{visit}/questions/{visit_question}` | مشرف، أدمن | `VisitQuestionController::update` |
| DELETE | `/api/react/visits/{visit}/questions/{visit_question}` | مشرف، أدمن | `VisitQuestionController::destroy` |

- المشرف في زياراته بس، وزيارة مشرف ثاني **404**. القراءة في أي حالة.
- **الإضافة والتعديل والمسح** والزيارة `scheduled` أو `assigned` بس. بعدها **409** `The questions of this visit can no longer be changed`.
- **سؤال المشرف** (`question_id` فاضي): نفس حقول وقواعد أسئلة القالب، ويتعدل كله وينمسح.
- **سؤال من القالب** (`question_id` فيه رقم): يتعدل `text` و`position` بس. `type` و`options` و`is_required` ترجع **422**.
- **مسح سؤال من القالب**: الاختياري ينمسح (**204**)، واللازم **409** `A required template question cannot be deleted`.
- `answer` و`answered_at` يقعدوا `null` لين يجاوب المفتش. المشرف يقرا الأجوبة من نفس القائمة.

**أجوبة المفتش (Flutter)**: القائمة 50 في الصفحة وتنقرا في أي حالة. الأجوبة تنبعت كلها في طلب واحد `PATCH .../questions` قبل `request-review`، والرد **204**. الزيارة لازم تكون `started`، غير هكي **409** `This visit is not started`.

```json
{ "answers": [
  { "visit_question_id": 7, "answer": "yes" },
  { "visit_question_id": 8, "answer": 12 }
] }
```

| `type` | `answer` المقبول |
|---|---|
| `yes_no` | `"yes"` أو `"no"` |
| `number` | رقم، لحد 3 أرقام بعد الفاصلة |
| `choice` | واحد من `options` بنفس النص |
| `text` | نص لحد 1000 حرف |

- يا كلهم يتحفظوا يا ولا واحد: جواب واحد غلط يرجع **422**، والخطأ فيه مكانه في القائمة (`answers.1.answer`).
- السؤال اللي ما تبعتش يقعد بجوابه القديم. أقصى عدد 200 جواب في الطلب، والسؤال ما يتكررش.
- الجواب يتخزن ويرجع نص دايماً (`5` ترجع `"5"`).
- `answer` مطلوب: `null` أو نص فاضي **422**. الجواب يتبدل بجواب ثاني لكن ما ينمسحش، والسؤال الاختياري اللي ما تجاوبش ما يتبعتش في القائمة.
- سؤال من زيارة ثانية **422**. زيارة مفتش ثاني **404**.
- لو المشرف رجع الزيارة، المفتش يدير `resume` وبعدها يقدر يعدل أجوبته.

**الإشعارات (`notifications`)** (2026-12-28): لما زيارة تتغير، يوصل إشعار للمشرف والمفتش متاعها، إلا اللي دار التغيير. الأدمن ما يوصله شي.

| Method | الرابط | مين | الدالة |
|---|---|---|---|
| GET | `/api/react/notifications` | مشرف، أدمن | `NotificationController::index` |
| POST | `/api/react/notifications/read` | مشرف، أدمن | `NotificationController::markAllRead` |

ونفس الرابطين للمفتش في `/api/flutter`. كل واحد يشوف إشعاراته بس.

```json
{ "unread_count": 1,
  "notifications": { "data": [ {
    "id": "...", "read_at": null, "created_at": "...",
    "data": { "change": "status_changed", "visit_id": 5, "status": "submitted", "changed_by": "...", "changed_by_role": "admin" }
  } ], "total": 1 } }
```

- `change`: `status_changed` (زيارة جديدة أو حالتها تغيرت) أو `business_changed` (المحل تبدل قبل البداية).
- القائمة 20 في الصفحة، الأحدث أولاً. `POST .../read` يعلم كل إشعاراتك مقروءة (**204**).
- تغيير الزيارة وإشعاراتها في `DB::transaction` وحدة: يا كلهم يتحفظوا يا ولا شي. طلب انرفض بـ 409 أو 422 ما يبعت شي.
- أي دالة جديدة تبدل حالة الزيارة لازم تنادي `$visit->notifyPeople(...)` داخل نفس الـ transaction.

**الـ push لتليفون المفتش** (2026-12-29): كل إشعار يوصل للمفتش يرن في تليفونه عن طريق Firebase. المشرف والأدمن ما عندهمش push.

| Method | الرابط | مين | الدالة |
|---|---|---|---|
| PUT | `/api/flutter/device-token` | مفتش | `DeviceTokenController::store` |

```json
{ "token": "..." }
```

- التطبيق يبعته بعد كل login، ولما Firebase يبدل الرقم. الرد **204**.
- الرقم مربوط بالـ login نفسه: logout أو دخول جديد أو توقيف الحساب يمسحه من الداتا بيس بروحه.
- `notifyPeople` يحط الـ push في جدول `jobs` داخل نفس الـ transaction، والـ container `queue-worker` يبعته. طلب المستخدم ما يستناش Firebase.
- اللي يوصل للتطبيق في `data`، وكلها نصوص: `change` و`visit_id` و`status`.
- التطبيق انمسح من التليفون: رقمه ينمسح. أي خطأ ثاني: 3 محاولات، وبعدها السبب ينكتب في `failed_jobs`.

**موقع المحل (`businesses.location`)**: `latitude` و`longitude` لازم الاثنين في الإضافة (**422** لو ناقص). في التعديل اختياري، بس الاثنين مع بعض. الرد في `/api/react/businesses` فيه `latitude` و`longitude`. تطبيق المفتش يوصله الموقع مع كل زيارة من زياراته.

**حالة المحل (`businesses.is_active`)**: `true` أو `false`، ولو ما انبعتش في الإضافة يكون `true`. عوّض `status` اللي كان نص حر. محل مسكر (`false`) ما تنضافش له زيارة جديدة، وما تتحولش له زيارة ثانية: **422**.
