# 6. المفتش يختار مخالفات التقرير

الملفات: `routes/flutter.php` و`app/Http/Controllers/InspectorReportController.php` (جديد)
الـ middleware: `auth:sanctum` و`role:inspector`.

**قبل PR 19:** المفتش ما عندوش طريقة يجيب قائمة أنواع المخالفات ولا يربطها بتقريره.
**بعد PR 19:** route لجلب القائمة، وroute لاختيار مخالفات التقرير.

## القائمة: `GET /api/flutter/violation-types`

```mermaid
sequenceDiagram
    participant App as Flutter
    participant Ctl as InspectorReportController@violationTypes
    participant DB as PostgreSQL
    App->>Ctl: GET /api/flutter/violation-types?page=1
    Ctl->>DB: ViolationType orderBy(name) paginate(50)
    Ctl-->>App: 200 page of violation types
```

- القائمة نفسها لكل المفتشين (مش متاعة مفتش معين)، فما فيش فحص `employee()` هنا، بس لازم توكن مفتش من الـ middleware.

## الاختيار: `PUT /api/flutter/visits/{visit}/report/violations`

```mermaid
sequenceDiagram
    participant App as Flutter
    participant Ctl as InspectorReportController@syncViolations
    participant RF as reportForVisit()
    participant DB as PostgreSQL
    App->>Ctl: PUT /visits/12/report/violations (violation_type_ids: [3, 8])
    Ctl->>RF: reportForVisit(request, 12)
    RF->>RF: employee(request) or 403
    RF->>DB: employee->visits()->findOrFail(12)
    alt visit 12 is not mine
        DB-->>App: 404
    end
    RF->>DB: visit->report
    alt the visit has no report yet
        RF-->>App: 404 This visit has no report yet
    end
    RF-->>Ctl: report
    Ctl->>Ctl: validate array, each id integer, exists, distinct
    alt invalid
        Ctl-->>App: 422
    else ok
        Ctl->>DB: report->violationTypes()->sync([3, 8])
        Note over DB: report_violations rows: add missing, delete the rest
        Ctl-->>App: 200 the report's violation types
    end
```

### الشرح
- `reportForVisit()` دالة `private` في `InspectorReportController`، يستعملها `syncViolations` و`addPhoto` و`addDocument`: تلقى الزيارة من زيارات المفتش، وتجيب تقريرها، ولو ما فيش تقرير ← **404**.
- `sync()` **تستبدل** القائمة: اللي في الطلب يتحط، واللي مش فيه يتشال من `report_violations`. يعني التطبيق يبعت القائمة كاملة كل مرة، مش المخالفة الجديدة بس. (بعكس `attach` اللي تضيف بس.)
- `distinct` يمنع نفس الرقم مرتين في الطلب.
- الترتيب: الـ 404 قبل الـ 422، يعني ما نفحصوش البيانات على تقرير مش متاعك.
