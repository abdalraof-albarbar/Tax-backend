# 1. `scopeVisibleTo`: مين يشوف شن

قبل PR 19، أي مشرف كان يشوف **كل** الزيارات والتقارير والصور والوثائق، حتى متاع مفتشين مش تبعه.
بعد PR 19، كل استعلام في React يبدا من `visibleTo($request->user())`، وهي تقرر الصفوف اللي يشوفها هذا المستخدم.

## السلسلة: من الصورة لين المشرف

```mermaid
flowchart TB
    U["$request->user()"] --> R{"user->role"}
    R -- admin --> ALL["No filter:<br/>every row"]
    R -- "supervisor (or other)" --> E{"user->employee<br/>exists?"}
    E -- no --> X["403<br/>This account has no employee record"]
    E -- yes --> S["employee->subordinates()<br/>employees where supervisor_no = my employee_no"]
    S --> V["Visit::visibleTo<br/>visits.employee_no IN (my inspectors)"]
    V --> RP["Report::visibleTo<br/>reports.visit_id IN (visible visits)"]
    RP --> PH["ReportPhoto::visibleTo<br/>report_photos.report_id IN (visible reports)"]
    RP --> DO["ReportDocument::visibleTo<br/>report_documents.report_id IN (visible reports)"]
```

### الشرح
- `app/Models/Visit.php` ← `scopeVisibleTo()`: هي الأساس.
  - الأدمن (`role === 'admin'`): ترجّع الاستعلام زي ما هو، يعني كل شي.
  - غيره: لو ما عندوش `employee` ← **403**. لو عنده: `whereIn('employee_no', $employee->subordinates()->select('employee_no'))`، يعني بس زيارات المفتشين اللي `supervisor_no` متاعهم يساوي رقمه.
- `app/Models/Report.php` ← `scopeVisibleTo()`: ما تعيدش القاعدة، تقول «التقارير اللي `visit_id` متاعها في الزيارات اللي `Visit::visibleTo` تسمح بيها».
- `app/Models/ReportPhoto.php` و`app/Models/ReportDocument.php` ← `scopeVisibleTo()`: نفس الفكرة خطوة لفوق: «الصور والوثائق اللي `report_id` متاعها في التقارير المسموحة».

يعني القاعدة مكتوبة في مكان واحد (`Visit`)، والباقي يركب عليها. لو تغيرت مين يشوف الزيارات، التقارير والصور والوثائق تتبعها لوحدها.

## الاستعلام اللي يطلع فعلاً (مشرف)

```mermaid
sequenceDiagram
    participant C as ReportPhotoController
    participant M as ReportPhoto::visibleTo
    participant DB as PostgreSQL
    C->>M: visibleTo(user)->findOrFail(7)
    M->>DB: SELECT * FROM report_photos WHERE photo_id = 7 AND report_id IN (SELECT report_id FROM reports WHERE visit_id IN (SELECT visit_id FROM visits WHERE employee_no IN (SELECT employee_no FROM employees WHERE supervisor_no = ?)))
    alt the photo belongs to one of my inspectors
        DB-->>M: 1 row
        M-->>C: ReportPhoto
    else another supervisor's inspector, or no such id
        DB-->>M: 0 rows
        M-->>C: ModelNotFoundException (404)
    end
```

- كله **استعلام واحد** بـ `IN (SELECT ...)` متداخلة، مش أربع استعلامات. `select('visit_id')` و`select('report_id')` هي اللي تخلي Laravel يحطهم subquery.
- الصورة متاع مفتش ثاني والصورة اللي مش موجودة أصلاً يرجعوا **نفس** الـ 404. هكي المشرف ما يقدرش يعرف إن الرقم موجود عند غيره.

## وين تنستعمل

| Controller | الدوال |
|---|---|
| `VisitController` | `index` و`show` و`update` و`destroy` |
| `ReportController` | الخمسة (و`store` يتأكد إن الزيارة مسموحة) |
| `ReportPhotoController` | الخمسة (و`store` و`update` يتأكدوا إن التقرير مسموح) |
| `ReportDocumentController` | نفس `ReportPhotoController` |

في Flutter ما نستعملوهاش: المفتش يبدا دايماً من `employee->visits()` (شوف [05](05-flutter-visit-status.md)).
