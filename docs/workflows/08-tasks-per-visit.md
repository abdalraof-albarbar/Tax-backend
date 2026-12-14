# 8. المهام (tasks) حسب نوع النشاط وربطها بالزيارات

الملفات: `app/Http/Controllers/TaskController.php` و`InspectorTaskController.php` (جديدين)، و`VisitController.php` (`store` و`show` و`syncTasks`).
الجداول: `tasks` (مربوط بـ `activity_types`) و`visit_task` (جدول الربط many-to-many).

**الفكرة:** كل بيزنس له نوع نشاط. كل نوع نشاط له مهام. لما المشرف ينشئ زيارة، النظام يضيف لها **كل مهام نوع نشاط البيزنس** تلقائياً، والمفتش يعلّم كل مهمة منجزة.

```mermaid
sequenceDiagram
    participant Sup as React (مشرف)
    participant V as VisitController@store
    participant DB as PostgreSQL
    participant Ins as Flutter (مفتش)
    participant T as InspectorTaskController
    Sup->>V: POST /visits {tax_number, employee_no, ...}
    V->>DB: create visit (داخل transaction)
    V->>DB: نوع نشاط البيزنس ثم كل مهام النوع
    V->>DB: attach إلى visit_task (is_done = false)
    V-->>Sup: 201 الزيارة ومعها tasks
    Ins->>DB: GET /visits/{id} فيها tasks
    Ins->>T: PATCH /visits/{id}/tasks/{task} {is_done: true}
    alt زيارة مفتش ثاني أو مهمة مش في الزيارة
        T-->>Ins: 404
    else
        T->>DB: updateExistingPivot (is_done, done_at = الوقت)
        T-->>Ins: 200 المهمة
    end
```

## القواعد
- الربط التلقائي يصير **عند الإنشاء بس**: مهمة تتضاف لنوع نشاط بعدين ما تروحش للزيارات الموجودة.
- نوع نشاط ما عنده مهام: الزيارة تتنشأ عادي بدون مهام.
- المشرف يعدّل مهام زيارة بـ `PUT /visits/{visit}/tasks` `{task_ids: [...]}`: مهام نوع نشاط البيزنس بس (غيرها **422**)، وزيارة مفتش مشرف ثاني **404**. المهام اللي تبقى تحافظ على حالتها (`is_done`)، لأن `sync` ما يلمسهاش.
- حذف مهمة مستعملة في زيارة: **409**. حذف نوع نشاط فيه بيزنسات أو مهام: **409**. حذف زيارة يحذف ربطها بالمهام (cascade).
