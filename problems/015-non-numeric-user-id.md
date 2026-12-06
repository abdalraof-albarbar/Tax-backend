# 015: رقم مستخدم مش رقم يطلع 500 على PostgreSQL

الحالة: ✅ محلولة (2026-12-06) / الخطورة: متوسطة / الملف: `app/Providers/RouteServiceProvider.php`

## شن المشكلة
جُربت يوم 2026-11-30 على PostgreSQL 18.3 محلي، بتوكن أدمن:

| الطلب | الرد |
|---|---|
| `GET /api/react/users/abc` | 500 `SQLSTATE[22P02] invalid input syntax for type bigint` |
| `GET /api/react/users/99999999999999999999` | 500 `SQLSTATE[22003] out of range` |

الصح **404**. وعلى SQLite ما تبانش، لأنها تقبل المقارنة وترجّع "ما فيش".
نفس الشي يصير في `update` و`destroy` لأنهم يستعملوا نفس `{user}` (ما جربتهمش).

## ليش تأثر
Laravel ياخذ النص من الرابط ويحطه في `where id = ?`، وPostgreSQL يرفض نص في عمود رقم.
لو `APP_DEBUG=true` الرد يبيّن تفاصيل الـ SQL.

## كيف تتصلح
في أول `boot()` في `RouteServiceProvider`، قبل `$this->routes(...)`:
```php
Route::pattern('user', '[0-9]{1,18}');
```
أي قيمة غير هكي ما تطابقش الـ route، فيرجع **404** بدون ما يوصل للداتا بيس.

جُربت الفكرة بدون تعديل المشروع: `GET` و`PATCH` و`DELETE` رجعوا 404.
وتأكدت المشكلة على داتا بيس السيرفر (PostgreSQL 17.11).

## ليش ما ينفعش validation داخل الدالة العادية
```
1. route match      <- pattern / whereNumber check here
2. middleware
3. model binding    <- select ... where id = 'abc'   (500)
4. your function    <- too late
```
`show(User $user)` معناها Laravel يجيب المستخدم **قبل** ما تبدا دالتك.

## الخيارات (جُربت يوم 2026-12-01 على PostgreSQL 18.3 محلي مؤقت، بنسخ من الكود)
| الطريقة | `users/abc` | رقم ضخم | وين تنكتب |
|---|---|---|---|
| بدون شي | 500 | 500 | - |
| `->whereNumber('user')` على **السطرين** | 404 | 500 | `routes/react.php` |
| `resolveRouteBinding` فيها `filter_var` | 404 | 404 | `User.php` (مكان واحد) |
| `show(string $user)` و `filter_var` | 404 | 404 | كل دالة: `show` و `update` و `destroy` |

لو حطيت `whereNumber` على سطر واحد بس، `users/abc` يرجع **405**.

`resolveRouteBinding` (في `User`):
```php
public function resolveRouteBinding($value, $field = null)
{
    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
        return null;   // Laravel turns null into 404
    }

    return parent::resolveRouteBinding($value, $field);
}
```

## الحل (تكتبه لما تصلّحها)
انحطت `Route::pattern` في `RouteServiceProvider::boot()` لكل الـ parameters اللي مفتاحها رقم:
`user` و`region` و`visit` و`report` و`report_photo` و`report_document` و`tax_declaration` و`violation_type`.
`business` و`employee` ما انضافوش لأن مفاتيحهم نص.

جُربت على داتا بيس السيرفر (PostgreSQL + PostGIS) داخل transaction واتعمل rollback: 36 طلب نجحوا.
`abc` والرقم الضخم يرجّعوا 404 في `GET` و`PATCH` و`DELETE`، والأرقام الصحيحة ومفاتيح النص تخدم عادي.

لو ضفت resource جديد مفتاحه رقم، **زيد اسمه في القائمة** (شرطة `-` في الرابط تولي `_` في الاسم).
