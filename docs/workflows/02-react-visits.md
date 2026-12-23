# 2. زيارات المشرف والأدمن (`/api/react/visits`)

> **قديم:** القواعد تبدلت بعد حالات الزيارة (2026-12-22): الحالة يحطها السيرفر، والمشرف يشوف زياراته بـ `supervisor_no`، والتعديل ما يمسش المفتش، والمسح للأدمن بس (المشرف يلغي بـ `cancel`). الجديد في [03-routes.md](../03-routes.md).

الملف: `app/Http/Controllers/VisitController.php`
الـ route: `Route::apiResource('visits', VisitController::class)` في `routes/react.php` تحت `role:supervisor,admin` (كانت موجودة قبل PR 19).

**قبل PR 19:** `index` يرجّع كل الزيارات لأي مشرف، و`store` و`show` و`update` و`destroy` كانوا فاضيين (`//`)، يعني يرجعوا 200 بدون بيانات وما يعملوش شي.
**بعد PR 19:** الخمسة شغالين، وكلهم يمروا على `visibleTo` أو على `rules()`.

## القائمة: `GET /api/react/visits`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as VisitController@index
    participant V as Visit::visibleTo
    participant DB as PostgreSQL
    App->>Ctl: GET /api/react/visits?page=1
    Ctl->>V: visibleTo(user)
    alt admin
        V-->>Ctl: no filter
    else supervisor
        V-->>Ctl: WHERE employee_no IN (my inspectors)
    end
    Ctl->>DB: orderBy(visit_id) paginate(20)
    DB-->>Ctl: page of visits
    Ctl-->>App: 200 { data, current_page, ... }
```

- قبل: `Visit::query()` (كل الزيارات). بعد: `Visit::visibleTo($request->user())`.

## الإضافة: `POST /api/react/visits`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as VisitController@store
    participant R as rules()
    participant Val as Validator
    participant DB as PostgreSQL
    App->>Ctl: POST visit_date, status, risk_level, tax_number, employee_no
    Ctl->>R: rules(request)
    alt not admin and no employee record
        R-->>App: 403 This account has no employee record
    end
    R-->>Ctl: rules (supervisorNo = my employee_no, or null for admin)
    Ctl->>Val: validate(data, rules)
    Val->>DB: tax_number exists in businesses and is_active?
    Val->>DB: employee_no exists in employees, user role = inspector, supervisor_no = supervisorNo?
    alt any rule fails
        Val-->>App: 422 errors (employee_no: The selected employee is not one of your inspectors)
    else all ok
        Ctl->>DB: Visit::create(validated)
        DB-->>Ctl: new visit
        Ctl-->>App: 201 visit
    end
```

### الشرح
- `rules()` دالة خاصة في نفس الـ controller، يستعملها `store` و`update`:
  - لو المستخدم مش أدمن، تجيب `employee` متاعه (ولو ما فيش ← **403**) وتحفظ `employee_no` متاعه في `$supervisorNo`.
  - `Rule::exists('employees', 'employee_no')->where(...)`: الموظف لازم يكون موجود، و`user_id` متاعه لمستخدم `role = 'inspector'`، ولو المستخدم مشرف لازم `supervisor_no` يساوي رقمه. يعني المشرف ما يقدرش يعطي زيارة لمفتش مش تبعه، ولا لمشرف ثاني.
  - `tax_number` لازم يكون في `businesses` و`is_active = true`. لو المحل مسكر: **422**. الزيارة الموجودة من قبل تقعد تتعدل عادي.
- رسالة `employee_no.exists` مكتوبة في الـ controller باش الخطأ يكون واضح بدل الرسالة العامة.
- `Visit::create(...)` يخدم لأن PR 19 ضاف `$fillable` في `app/Models/Visit.php`. بدونها Laravel يطلع `MassAssignmentException`.
- `store` ما يحتاجش `visibleTo`: الزيارة لسه ما كانتش، والحماية هي قاعدة `employee_no`.

## العرض: `GET /api/react/visits/{visit}`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as VisitController@show
    participant V as Visit::visibleTo
    participant DB as PostgreSQL
    App->>Ctl: GET /api/react/visits/12
    Ctl->>V: visibleTo(user)->findOrFail(12)
    V->>DB: SELECT ... WHERE visit_id = 12 AND (scope)
    alt not found or not my inspector
        DB-->>App: 404
    else found
        Ctl->>DB: load business, employee, report(report_id, visit_id, status)
        Ctl-->>App: 200 visit with business, employee, report
    end
```

- قبل: `show(Visit $visit)` (route model binding يلقى أي زيارة بالرقم) والدالة فاضية.
- بعد: `show(Request $request, int $visit)`. الرقم يوصل `int`، والبحث نديروه إحنا من `visibleTo`، باش زيارة مفتش ثاني تطلع 404.
- `report:report_id,visit_id,status`: نجيبوا بس هالأعمدة من التقرير (مش الموقع والـ QR)، والـ `visit_id` لازم يكون فيهم باش Laravel يربطهم.

## التعديل: `PUT/PATCH /api/react/visits/{visit}`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as VisitController@update
    participant V as Visit::visibleTo
    participant Val as Validator
    participant DB as PostgreSQL
    App->>Ctl: PATCH /api/react/visits/12 (any of the fields)
    Ctl->>V: visibleTo(user)->findOrFail(12)
    alt not visible
        V-->>App: 404
    end
    Ctl->>Val: validate(data, rules(request, partial = true))
    alt invalid (for example employee_no of another supervisor's inspector)
        Val-->>App: 422
    else ok
        Ctl->>DB: visit->update(validated)
        Ctl-->>App: 200 visit
    end
```

- `rules($request, true)` تحط `sometimes|` قبل كل حقل: الحقل اللي ما تبعتهوش ما يتفحصش وما يتغيرش، واللي تبعته لازم يكون صحيح.
- الترتيب مهم: أول `visibleTo` (404)، وبعدين `validate` (422). يعني ما يتفحصش طلب على زيارة مش من حقك.

## الحذف: `DELETE /api/react/visits/{visit}`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as VisitController@destroy
    participant V as Visit::visibleTo
    participant DB as PostgreSQL
    App->>Ctl: DELETE /api/react/visits/12
    Ctl->>V: visibleTo(user)->findOrFail(12)
    alt not visible
        V-->>App: 404
    end
    Ctl->>DB: visit->report()->exists()?
    alt the visit has a report
        DB-->>App: 409 This visit already has a report
    else no report
        Ctl->>DB: visit->delete()
        Ctl-->>App: 204
    end
```

- الـ 409 تحمي التقرير وصوره ووثائقه: ما نمسحوش زيارة وراها شغل مفتش.
