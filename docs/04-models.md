# 4. الـ Models

الموديل كلاس يمثّل جدول. من خلاله تقرا وتكتب في الجدول بدون SQL.

## كيف الموديل يعرف جدوله؟
Laravel يحوّل اسم الكلاس لصيغة الجمع بحروف صغيرة و `_`:
| Model | الجدول |
|---|---|
| `User` | `users` |
| `TaxDeclaration` | `tax_declarations` |
| `ReportPhoto` | `report_photos` |

لو الاسم ما يمشيش على القاعدة: `protected $table = 'اسم_الجدول';`

## المفتاح الأساسي لو مش `id`
```php
protected $primaryKey = 'employee_no';  // اسم العمود
public $incrementing = false;           // مش رقم يزيد تلقائياً
protected $keyType = 'string';          // نوعه نص
```
ولما يكون رقم تلقائي لكن باسم ثاني (مثل `region_id`)، تكفي `$primaryKey`.

مثال: `Employee` مفتاحه `employee_no` (نص)، فيحتاج الثلاث سطور.

## الـ Models توا
`User` و`Employee` (بدل `Inspector` و`Supervisor`) و`Region` و`Business` و`TaxDeclaration` و`Visit`
و`Report` و`ReportPhoto` و`ReportDocument`.
## الـ timestamps
كل الجداول فيها `created_at` و`updated_at` (`$table->timestamps()` في الـ migration).
فالـ Models ما تحتاجش `$timestamps = false`، وLaravel يعبّي العمودين لوحده عند الإنشاء والتعديل.

لو تبي تضيفهم لجدول موجود على داتا بيس شغالة: migration جديد بـ `Schema::table`.
وإحنا في مرحلة التطوير، عدلنا ملفات الـ create مباشرة، ونشغّل `migrate:refresh` (يمسح كل الداتا).

لو ما كانش العمودين موجودين، الـ `save()` يطلع `no column named updated_at`.

## `$fillable`
الأعمدة المسموح تتعبّى مرة وحدة بـ `create([...])` أو `update([...])`.
أي عمود مش في القائمة يتجاهله Laravel. هذي حماية اسمها **mass assignment**.
- `password` تقعد في `fillable`، لأن المستخدم يحتاج يحطها.
- `role` **ما نحطوهاش**، عشان ما حد يبعت `"role":"supervisor"` ويرقّي روحه. نعطيها قيمة في الكود:
```php
$user = new User($request->only('name', 'email', 'password'));
$user->role = 'inspector';
$user->save();
```

## `$hidden`
أعمدة ما تطلعش في الـ JSON. مثال: `password`.

## `$casts`
تحويل تلقائي للقيمة:
```php
'password' => 'hashed',   // تتشفّر تلقائياً قبل الحفظ
```

## الـ traits في User
| Trait | شن يدير | محتاجينه؟ |
|---|---|---|
| `HasApiTokens` (Sanctum) | يعطي كل مستخدم توكن بعد تسجيل الدخول. Flutter وReact يبعتوه في الهيدر: `Authorization: Bearer <token>` | نعم، لكن يحتاج جدول `personal_access_tokens` |
| `Notifiable` | إرسال إشعارات (إيميل، SMS...) | لا حالياً |
| `remember_token` | خاصية "تذكرني" في تسجيل الدخول بالـ session (للويب) | لا، حذفناه |

## موديل `User` الحالي باختصار
```php
use HasApiTokens;
public $timestamps = false;
protected $fillable = ['name', 'email', 'password'];
protected $hidden = ['password'];
protected $casts = ['password' => 'hashed'];
```

## الـ local scope: `scopeVisibleTo` (المشرف يشوف شغل مفتشينه بس)
الـ scope دالة في الموديل اسمها تبدا بـ `scope`، تزيد شرط على الاستعلام. تناديها من غير الكلمة `scope`:
`Visit::visibleTo($user)` تنادي `scopeVisibleTo`، وLaravel يبعتلها الاستعلام لوحده كأول متغيّر.

```php
public function scopeVisibleTo(Builder $query, User $user): Builder
{
    if ($user->role === 'admin') { return $query; }
    $employee = $user->employee;
    abort_if(! $employee, 403, 'This account has no employee record');
    return $query->whereIn('employee_no', $employee->subordinates()->select('employee_no'));
}
```

- **`Builder $query`**: الاستعلام اللي قاعد يتبنى على جدول `visits` (لسه ما تنفذش). نزيدوا عليه شرط ونرجعوه.
- **`User $user`**: المستخدم اللي داخل. `Builder` و`User` قبل المتغيّرات اسمهم type hints: يقولوا لـ PHP شن النوع المتوقع، ولو جا نوع ثاني يطلع خطأ بدري. الدالة تخدم من غيرهم، لكن بيهم الكود أوضح والمحرر يكمّلك الأسماء.
- **`: Builder`** في الآخر: نوع اللي ترجعه، عشان تقدر تكمّل `->where(...)->get()` بعدها.
- **الأدمن**: يرجع الاستعلام زي ما هو، يعني كل الزيارات.
- **مستخدم ما عنده سجل في `employees`**: **403**.
- **المشرف**: `subordinates()` علاقة `hasMany(Employee::class, 'supervisor_no', 'employee_no')`، يعني الموظفين اللي `supervisor_no` متاعهم = رقم المشرف. و`select('employee_no')` تخليها استعلام فرعي يرجع أرقامهم بس، ما تجيبش البيانات لـ PHP.

### الـ SQL اللي يطلع
البحث في جدول `visits`، والفلترة باستعلام فرعي على جدول `employees`. لمشرف رقم موظفه `7`، الاستعلام `Visit::visibleTo($user)->get()` يطلع تقريباً:
```sql
select * from "visits"
where "employee_no" in (
    select "employee_no" from "employees"
    where "employees"."supervisor_no" = '7'
      and "employees"."supervisor_no" is not null
)
```
- الـ `'7'` بين علامتين لأن `employee_no` نص (`$keyType = 'string'`).
- `is not null` يزيدها Laravel لوحده في أي علاقة `hasMany`، ما تأثرش على النتيجة.
- استعلام واحد يروح للداتا بيس، مش اثنين.
- تقدر تشوفه بنفسك: `Visit::visibleTo($user)->toRawSql()` في `php artisan tinker`.

### نفس القاعدة على التقارير والصور والوثائق
ما نعيدوش الشرط، كل موديل يبني على اللي قبله:
```php
// Report
return $query->whereIn('visit_id', Visit::visibleTo($user)->select('visit_id'));
// ReportPhoto و ReportDocument
return $query->whereIn('report_id', Report::visibleTo($user)->select('report_id'));
```
فلو تبدلت قاعدة المشرف، تتبدل في `Visit` بس، والباقي يمشي وراها.

#### ليش الصور والوثائق تحتاج scope متاعها؟
الصور والوثائق هي دليل المفتش: لما يزور محل ويلقى مخالفة، يصوّرها ويرفعها مع التقرير، باش المشرف يشوف بعينه قبل ما يعتمد المحضر. والوثائق نفس الشي، زي فاتورة أو رخصة.
وفي React روابط تفتح الصورة أو الوثيقة برقمها هي مباشرة، مش من خلال التقرير: `GET` و`PUT` و`DELETE` على `/report-photos/{id}` و`/report-documents/{id}`، والقائمة `GET /report-photos`. فلو ما فيش scope، المشرف يقدر يبدّل الرقم في الرابط ويشوف (أو يعدّل أو يحذف) ملف مفتش مشرف ثاني. بالـ scope، `findOrFail()` ما تلقاهاش وترجع **404**.

#### سطر بسطر: `ReportPhoto::scopeVisibleTo`
```php
return $query->whereIn('report_id', Report::visibleTo($user)->select('report_id'));
```
- `$query`: استعلام على جدول `report_photos` (أو `report_documents` في `ReportDocument`).
- `whereIn('report_id', ...)`: خلي بس الصور اللي `report_id` متاعها موجود في القائمة اللي جاية.
- `Report::visibleTo($user)`: التقارير اللي المستخدم يقدر يشوفها، وهذي بدورها تنادي `Visit::visibleTo($user)`.
- `->select('report_id')`: من التقارير هذي ناخذوا رقم التقرير بس، فتصير استعلام فرعي داخل الـ `IN`، مش قائمة تتجاب لـ PHP.

السلسلة: صورة ← تقرير (`report_id`) ← زيارة (`visit_id`) ← مفتش (`employee_no`) ← مشرفه (`supervisor_no`).

الـ SQL الكامل لصور مشرف رقم موظفه `7` (`ReportPhoto::visibleTo($user)->get()`):
```sql
select * from "report_photos"
where "report_id" in (
    select "report_id" from "reports"
    where "visit_id" in (
        select "visit_id" from "visits"
        where "employee_no" in (
            select "employee_no" from "employees"
            where "employees"."supervisor_no" = '7'
              and "employees"."supervisor_no" is not null
        )
    )
)
```
ثلاث استعلامات فرعية جوا بعض، لكن كلها تمشي للداتا بيس **مرة وحدة**. وللأدمن ما يتزادش أي شرط (لأن `Visit::visibleTo` ترجع الاستعلام زي ما هو)، فيطلع `select "report_id" from "reports" where "visit_id" in (select "visit_id" from "visits")`، يعني كل الصور اللي ليها تقرير.

### ليش مش SQL مباشر (`DB::select`)؟
الـ SQL فوق هو نفسه اللي Eloquent يبعته، فما فيش فرق في السرعة. لكن الـ scope ينضاف لأي استعلام (`->where(...)`، `->paginate()`، `findOrFail`)، ويرجع Models مش صفوف خام، وأسماء الأعمدة مكتوبة مرة وحدة في العلاقة. SQL مباشر يفيد لتقرير ثقيل فيه `join` وحسابات كثيرة، مش لشرط صلاحيات زي هذا.

## `pluck`: عمود واحد كقائمة

`pluck` تجيب **عمود واحد** من كل الصفوف، مش كائنات كاملة.

| id | name | role |
|---|---|---|
| 7 | علي | inspector |
| 8 | منى | inspector |
| 9 | خالد | supervisor |

```php
User::pluck('name');                                   // ['علي', 'منى', 'خالد']
User::where('role', 'inspector')->pluck('id');         // [7, 8]
User::pluck('name', 'id');                             // [7 => 'علي', 8 => 'منى', 9 => 'خالد']  (القيمة ثم المفتاح)
```

- `get()` ترجع كائنات كاملة (`id`، `name`، `email`...)، و`pluck('id')` ترجع الأرقام بس.
- الـ SQL للسطر الثاني: `select id from users where role = 'inspector'`.

## فحص المفتش في `VisitController`: الكود الحالي وتوصية المراجعة

**الكود الحالي** (اللي معتمدينه) استعلام فرعي داخل الداتا بيس:

```php
$inspectorEmployee = Rule::exists('employees', 'employee_no')
    ->where(function ($query) use ($supervisorNo) {
        $query->whereIn('user_id', function ($users) {
            $users->select('id')->from('users')->where('role', 'inspector');
        });

        if ($supervisorNo !== null) {
            $query->where('supervisor_no', $supervisorNo);
        }
    });
```

**نسخة أقصر جربناها** بـ `pluck` (PR 33) ورجعنا عنها:

```php
$inspectorIds = User::where('role', 'inspector')->pluck('id');

$inspectorEmployee = Rule::exists('employees', 'employee_no')
    ->whereIn('user_id', $inspectorIds);

if ($supervisorNo !== null) {
    $inspectorEmployee->where('supervisor_no', $supervisorNo);
}
```

| | استعلام فرعي (الحالي) | `pluck` |
|---|---|---|
| القراءة | دوال داخل دوال | أسهل |
| أرقام المفتشين | تقعد في الداتا بيس | تنجاب **كلها** لـ PHP |
| لما يكثر المفتشين | حجم الاستعلام ثابت | الاستعلام والذاكرة يكبروا، ولأعداد كبيرة جداً ممكن يتعدى حد الداتا بيس ويفشل الحفظ |
| تعديل بدون `employee_no` | ما يسألش على المفتشين | يجيب الأرقام على الفاضي |

**التوصية** (ملاحظة مراجع الكود على PR 33): لو الكود فيه قائمة تكبر مع الوقت، خلي الفلترة داخل الداتا بيس (استعلام فرعي). و`pluck` تنفع للقوائم الصغيرة.
