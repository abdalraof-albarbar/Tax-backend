# مخططات سير العمل (PR 19)

كل ملف هنا يرسم **مسار طلب واحد** تغيّر أو انضاف في PR 19: الطلب يطلع من التطبيق (React أو Flutter)، يمر على الـ route والـ middleware، يوصل للـ controller، يتفحص (validate وscope)، يكلم الداتا بيس، ويرجع الرد.
وتحت كل رسمة شرح: الملفات والدوال اللي يمر عليها، وشن اتغير قبل PR 19 وبعده.

الرسومات مكتوبة بـ [Mermaid](https://mermaid.js.org)، وGitHub يعرضها رسمة مباشرة لما تفتح الملف.

## الطريق المشترك لكل طلب

أي طلب، قبل ما يوصل للـ controller، يمر على نفس الخطوات:

```mermaid
flowchart LR
    A["App<br/>(React / Flutter)"] --> B["RouteServiceProvider<br/>prefix api/react or api/flutter"]
    B --> C["ForceJsonResponse<br/>Accept: application/json"]
    C --> D{"Route::pattern<br/>id is a number?"}
    D -- no --> E1["404"]
    D -- yes --> F{"auth:sanctum<br/>valid token?"}
    F -- no --> E2["401 Unauthenticated"]
    F -- yes --> G{"role:...<br/>EnsureRole"}
    G -- "wrong role or is_active = false" --> E3["403 Forbidden"]
    G -- ok --> H["Controller"]
```

- `app/Providers/RouteServiceProvider.php`: يربط `routes/react.php` بـ `/api/react` و`routes/flutter.php` بـ `/api/flutter`، و`Route::pattern` يخلي `{visit}` و`{report}` وغيرهم أرقام بس.
- `app/Http/Middleware/ForceJsonResponse.php`: كل أخطاء `api/*` ترجع JSON (حتى الـ 422 والـ 404).
- `app/Http/Middleware/EnsureRole.php`: React فيها `role:supervisor,admin`، وFlutter فيها `role:inspector`.

هذا الجزء ما تغيرش في PR 19. التغيير كله **بعد** ما الطلب يوصل للـ controller.

## الملفات

| # | الملف | المسار |
|---|---|---|
| 1 | [01-visible-to-scope.md](01-visible-to-scope.md) | `scopeVisibleTo`: مين يشوف شن (أدمن، مشرف) في الزيارات والتقارير والصور والوثائق |
| 2 | [02-react-visits.md](02-react-visits.md) | `/api/react/visits`: القائمة والإضافة والعرض والتعديل والحذف |
| 3 | [03-react-reports.md](03-react-reports.md) | `/api/react/reports`: كل دالة صارت تمر على `visibleTo` |
| 4 | [04-react-photos-documents.md](04-react-photos-documents.md) | `/api/react/report-photos` و`/report-documents` |
| 5 | [05-flutter-visit-status.md](05-flutter-visit-status.md) | `PATCH /api/flutter/visits/{visit}` والـ trait `FindsInspectorEmployee` |
| 6 | [06-flutter-violations.md](06-flutter-violations.md) | `GET /violation-types` و`PUT /visits/{visit}/report/violations` |
| 7 | [07-flutter-photos-documents.md](07-flutter-photos-documents.md) | `POST /visits/{visit}/report/photos` و`/documents` |

## كل ملف كود اتغير، وين مرسوم

| ملف الكود | الحالة | المسار |
|---|---|---|
| `app/Models/Visit.php` | تعديل: `$fillable` و`scopeVisibleTo` | 1، 2 |
| `app/Models/Report.php` | تعديل: `scopeVisibleTo` | 1، 3 |
| `app/Models/ReportPhoto.php` | تعديل: `scopeVisibleTo` | 1، 4 |
| `app/Models/ReportDocument.php` | تعديل: `scopeVisibleTo` | 1، 4 |
| `app/Http/Controllers/VisitController.php` | تعديل: الدوال الخمس و`rules()` | 2 |
| `app/Http/Controllers/ReportController.php` | تعديل: `visibleTo` في كل دالة | 3 |
| `app/Http/Controllers/ReportPhotoController.php` | تعديل: `visibleTo` في كل دالة | 4 |
| `app/Http/Controllers/ReportDocumentController.php` | تعديل: `visibleTo` في كل دالة | 4 |
| `app/Http/Controllers/Concerns/FindsInspectorEmployee.php` | جديد | 5، 6، 7 |
| `app/Http/Controllers/InspectorVisitController.php` | تعديل: `updateStatus()` ونقل `employee()` للـ trait | 5 |
| `app/Http/Controllers/InspectorReportController.php` | جديد | 6، 7 |
| `routes/flutter.php` | تعديل: 5 routes جداد | 5، 6، 7 |

`routes/react.php` ما تغيرش: `Route::apiResource('visits', ...)` كان موجود، بس الدوال كانت فاضية.

## أرقام الردود في الرسومات

| الرقم | المعنى |
|---|---|
| 200 | تمام، والرد فيه البيانات |
| 201 | انضاف سجل جديد |
| 204 | انمسح، والرد فاضي |
| 401 | ما فيش توكن أو التوكن غلط |
| 403 | الدور غلط، أو الحساب ما عندوش سجل موظف |
| 404 | مش موجود، **أو** موجود بس مش من حقك تشوفه |
| 409 | ما ينفعش: مثلاً زيارة عندها تقرير |
| 422 | البيانات المبعوثة غلط (الـ validate فشل) |
- [08-tasks-per-visit.md](08-tasks-per-visit.md): المهام حسب نوع النشاط وربطها بالزيارات.
