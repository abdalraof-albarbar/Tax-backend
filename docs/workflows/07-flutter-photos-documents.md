# 7. المفتش يرفع صور ووثائق للتقرير

الملفات: `routes/flutter.php` و`app/Http/Controllers/InspectorReportController.php` (جديد)
الـ routes: `POST /api/flutter/visits/{visit}/report/photos` و`POST /api/flutter/visits/{visit}/report/documents`
الـ middleware: `auth:sanctum` و`role:inspector`.

**قبل PR 19:** رفع الصور والوثائق كان في React بس (`/report-photos` و`/report-documents`)، وهذي للمشرف والأدمن.
**بعد PR 19:** المفتش يرفعهم من Flutter على تقرير زيارته، وما يحتاجش يعرف `report_id`: يكفي رقم الزيارة.

```mermaid
sequenceDiagram
    participant App as Flutter
    participant Ctl as InspectorReportController@addPhoto
    participant RF as reportForVisit()
    participant Disk as Storage local
    participant DB as PostgreSQL
    App->>Ctl: POST /visits/12/report/photos (multipart photo)
    Ctl->>RF: reportForVisit(request, 12)
    alt no employee record
        RF-->>App: 403
    else visit 12 is not mine
        RF-->>App: 404
    else no report yet
        RF-->>App: 404 This visit has no report yet
    end
    RF-->>Ctl: report
    Ctl->>Ctl: validate photo jpg/jpeg/png, max 5MB
    alt invalid
        Ctl-->>App: 422
    else ok
        Ctl->>Disk: store in report_photos
        Disk-->>Ctl: path
        Ctl->>DB: ReportPhoto::create(report_id, photo_url = path)
        Ctl-->>App: 201 photo
    end
```

### الشرح
- `addDocument()` نفس الشي بالضبط، الفرق: الحقل اسمه `document`، ويقبل `pdf,jpg,jpeg,png`، وينحفظ في `report_documents` وجدول `report_documents`.
- `report_id` ياخذه الكود من `reportForVisit()`، مش من الطلب. هكي المفتش ما يقدرش يبعت رقم تقرير مفتش ثاني.
- الملف ينحفظ على القرص بس **بعد** ما الزيارة والتقرير والـ validate يعدوا كلهم.
- `max:5120` بالكيلوبايت = 5MB.

## نفس الملف، طريقين

```mermaid
flowchart TB
    subgraph React["React: supervisor / admin"]
        R1["POST /api/react/report-photos<br/>report_id from the request"] --> R2{"Report::visibleTo<br/>has report_id?"}
        R2 -- no --> R404["404 Report not found"]
    end
    subgraph Flutter["Flutter: inspector"]
        F1["POST /api/flutter/visits/{visit}/report/photos<br/>visit id from the URL"] --> F2{"employee->visits()<br/>has the visit, and it has a report?"}
        F2 -- no --> F404["404"]
    end
    R2 -- yes --> S["store file in report_photos"]
    F2 -- yes --> S
    S --> DB["ReportPhoto::create (201)"]
```

- الاتنين يكتبوا في نفس الجدول ونفس المجلد. الفرق في **مين** يتفحص وكيف: المشرف بالـ scope على التقرير، والمفتش بزياراته هو.

## فتح الملف: `GET /api/flutter/visits/{visit}/report/photos/{id}/file`

- `reportForVisit()` الأول (زيارة مش متاعه **404**)، بعدين `$report->photos()->findOrFail(id)`: الصورة لازم تكون من تقرير **الزيارة هذي**، غير كذا **404**.
- الوثيقة نفس الشي: `/report/documents/{id}/file`.
- في Flutter: `Image.network(url, headers: {'Authorization': 'Bearer $token'})`. الملفات خاصة ([المشكلة 021](../../problems/021-report-files-public.md)).
