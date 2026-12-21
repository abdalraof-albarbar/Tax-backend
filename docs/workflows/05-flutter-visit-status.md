# 5. المفتش يغير حالة زيارته (`PATCH /api/flutter/visits/{visit}`)

> **قديم:** الرابط هذا **تشال** (2026-12-22) بعد ما `status` ولى `ENUM`. الجديد في [03-routes.md](../03-routes.md).

الملفات: `routes/flutter.php` و`app/Http/Controllers/InspectorVisitController.php` و`app/Http/Controllers/Concerns/FindsInspectorEmployee.php`
الـ middleware: `auth:sanctum` و`role:inspector`.

**قبل PR 19:** المفتش يقدر يشوف زياراته ويضيف تقرير، بس ما يقدرش يغير حالة الزيارة.
**بعد PR 19:** route جديد `PATCH /visits/{visit}` ← `updateStatus()`.

```mermaid
sequenceDiagram
    participant App as Flutter
    participant MW as auth:sanctum + role:inspector
    participant Ctl as InspectorVisitController@updateStatus
    participant T as FindsInspectorEmployee::employee()
    participant DB as PostgreSQL
    App->>MW: PATCH /api/flutter/visits/12 (status)
    alt no token / not an inspector
        MW-->>App: 401 / 403
    end
    MW->>Ctl: request
    Ctl->>T: employee(request)
    alt the user has no employee record
        T-->>App: 403 This account has no employee record
    end
    T-->>Ctl: my Employee
    Ctl->>DB: employee->visits()->findOrFail(12)
    alt visit 12 is not mine
        DB-->>App: 404
    end
    Ctl->>Ctl: validate status in (مجدولة, مكتملة)
    alt any other value
        Ctl-->>App: 422
    else ok
        Ctl->>DB: visit->update(status)
        Ctl-->>App: 200 visit
    end
```

### الشرح
- `employee->visits()->findOrFail(12)`: البحث يبدا من زيارات المفتش هو (`visits.employee_no = رقمه`)، فزيارة مفتش ثاني ما تتلقاش ← **404**. هذا بديل `visibleTo` في Flutter.
- المفتش يقدر يغير `status` بس، ولقيمتين بس: `مجدولة` أو `مكتملة`. باقي الحقول (التاريخ، المنشأة، المفتش) للمشرف من React.

## الـ trait `FindsInspectorEmployee`

**قبل PR 19:** الدالة `employee()` كانت `private` داخل `InspectorVisitController`.
**بعد PR 19:** انتقلت لـ `app/Http/Controllers/Concerns/FindsInspectorEmployee.php`، والـ controllerين يستعملوها بـ `use FindsInspectorEmployee;`.

```mermaid
flowchart LR
    T["FindsInspectorEmployee<br/>employee(Request): Employee"]
    T --> A["InspectorVisitController<br/>index, show, report, storeReport, updateStatus"]
    T --> B["InspectorReportController<br/>addPhoto, addDocument"]
    T -.-> X["user->employee is null: 403"]
```

- الدالة نفسها ما تغيرتش: `$request->user()->employee`، ولو `null` ← **403**.
- كل طلب للمفتش يمر عليها أول شي، فهي نقطة الأمان في Flutter. وجودها في مكان واحد يعني لو تغيرت تتغير للاتنين.
