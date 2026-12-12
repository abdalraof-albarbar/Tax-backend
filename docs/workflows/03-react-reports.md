# 3. تقارير المشرف والأدمن (`/api/react/reports`)

الملف: `app/Http/Controllers/ReportController.php`
الـ route: `Route::apiResource('reports', ReportController::class)` في `routes/react.php` (ما تغيرش).

**قبل PR 19:** الدوال الخمس شغالة، بس على **كل** التقارير. `show` و`update` و`destroy` كانوا ياخدوا `Report $report` (route model binding)، يعني أي مشرف يكتب أي رقم يوصل للتقرير.
**بعد PR 19:** كل دالة تبدا من `Report::visibleTo($request->user())`، و`store` يتأكد إن الزيارة تبعه.

## القائمة والعرض والتعديل والحذف

الأربعة نفس الطريق، الفرق بس في آخر خطوة:

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as ReportController
    participant S as Report::visibleTo
    participant DB as PostgreSQL
    App->>Ctl: GET /reports, GET /reports/5, PATCH /reports/5, DELETE /reports/5
    Ctl->>S: visibleTo(user)
    S-->>Ctl: reports.visit_id IN (visible visits)
    alt index
        Ctl->>DB: orderBy(report_id) paginate(20)
        Ctl-->>App: 200 page
    else show / update / destroy
        Ctl->>DB: findOrFail(5) inside the scope
        alt not my inspector's report
            DB-->>App: 404
        else show
            Ctl-->>App: 200 report
        else update
            Ctl->>Ctl: validate status (sometimes, string, max 255) or 422
            Ctl->>DB: update
            Ctl-->>App: 200 report
        else destroy
            Ctl->>DB: delete
            Ctl-->>App: 204
        end
    end
```

- التوقيع اتغير من `show(Report $report)` لـ `show(Request $request, int $report)`، ونفس الشي في `update` و`destroy`. السبب: route model binding يدور في الجدول كله، وإحنا نبو البحث داخل الـ scope.

## الإضافة: `POST /api/react/reports`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as ReportController@store
    participant Val as Validator
    participant V as Visit::visibleTo
    participant DB as PostgreSQL
    App->>Ctl: POST visit_id, status, latitude, longitude, report_time, qr_code
    Ctl->>Val: validate (visit_id exists in visits, unique in reports)
    alt invalid or the visit already has a report
        Val-->>App: 422
    end
    Ctl->>V: visibleTo(user)->whereKey(visit_id)->exists()
    alt the visit is not one of my inspectors' visits
        V-->>App: 404 Visit not found
    else visible
        Ctl->>DB: Report::createWithLocation(data)
        Ctl-->>App: 201 report
    end
```

- السطر الجديد: `abort_unless(Visit::visibleTo($request->user())->whereKey($data['visit_id'])->exists(), 404, 'Visit not found')`.
- `whereKey()` = `where('visit_id', ...)` (لأن `$primaryKey = 'visit_id'`)، و`exists()` ترجع `true` أو `false` بدون ما تجيب الصف.
- ليش 404 مش 403؟ نفس فكرة [01](01-visible-to-scope.md): زيارة مفتش ثاني نعاملوها كأنها مش موجودة.
- هنا الـ validate قبل الـ scope (بعكس `update`)، لأن نحتاجوا `visit_id` المتفحص باش نسألوا عليه.
