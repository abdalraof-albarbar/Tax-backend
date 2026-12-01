# 016: أي مستخدم مسجّل يقدر يعرف أرقام المستخدمين الموجودين

الحالة: ⏳ مفتوحة / الخطورة: منخفضة / الملف: `app/Providers/AppServiceProvider.php` (مقترح)

## شن المشكلة
جُربت يوم 2026-12-01 على SQLite، بتوكن مفتش (ونفسها للمشرف):

| الطلب | الرد |
|---|---|
| `GET/PATCH/DELETE /api/react/users/1` (موجود) | 403 |
| `GET/PATCH/DELETE /api/react/users/999` (مش موجود) | 404 |

Laravel يدوّر على المستخدم (`SubstituteBindings`) **قبل** ما يفحص `role`.

## ليش تأثر
مستخدم ما عندهش صلاحية يعرف أي أرقام موجودة. وبنفس السبب يقدر يطلّع 500 المشكلة 015.

## كيف تتصلح
خلّي `EnsureRole` يشتغل قبل الـ binding، في `boot()` متاع `AppServiceProvider`:
```php
$this->app->make(\Illuminate\Contracts\Http\Kernel::class)->addToMiddlewarePriorityBefore(
    \Illuminate\Routing\Middleware\SubstituteBindings::class,
    \App\Http\Middleware\EnsureRole::class
);
```
جُربت يوم 2026-12-01 على نسخة من `AppServiceProvider` (بدون تعديل المشروع): ردود 999 ولّت 403.
الباقي: المشرف في `GET users/999` يقعد 404 (و 403 لحساب مش مفتش)، لأن دوره مسموحله بالرابط.

## الحل (تكتبه لما تصلّحها)
