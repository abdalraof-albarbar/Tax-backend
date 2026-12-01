# 012: طلب API بدون `Accept: application/json` يطلع 500 أو 302

الحالة: ✅ محلولة (2026-12-01) / الخطورة: عالية / الملف: `app/Http/Middleware/Authenticate.php`

## شن المشكلة
جُربت يوم 2026-11-30 بـ `Accept: */*` (زي Postman بدون إعداد):

| الطلب | الرد |
|---|---|
| رابط محمي بدون توكن | 500 `Route [login] not defined.` |
| body فيه خطأ validation | 302 تحويل لـ `/` |
| رقم مستخدم مش موجود | 404 صفحة HTML |

مع `Accept: application/json` الردود صحيحة (401 و422 و404 بـ JSON).
وتأكدت نفس النتيجة على PostgreSQL (محلي 18.3 والسيرفر 17.11).

## ليش تأثر
Laravel يحسب الطلب جاي من متصفح، فيحاول يحوّله لصفحة `login` مش موجودة.
تطبيق Flutter ما يبعثش الـ header هذا من روحه.

## كيف تتصلح
middleware يفرض الـ header على طلبات `api/*`، وينحط في `$middleware` (العامة) في `Kernel.php`:
```php
public function handle(Request $request, Closure $next): Response
{
    if ($request->is('api/*')) {
        $request->headers->set('Accept', 'application/json');
    }

    return $next($request);
}
```
جُربت الفكرة بدون تعديل المشروع: 401 و422 و404 كلهم JSON.
الشرح المفصّل: [19-problems-explained.html](../docs/19-problems-explained.html)

## الحل (تكتبه لما تصلّحها)

`ForceJsonResponse` تضيف `Accept: application/json` على `api/*`، ومسجّلة في `$middleware` العامة.
و `redirectTo` في `Authenticate` ترجّع `null`.
جُربت يوم 2026-12-01 على الكود الحالي بدون الـ header: بدون توكن 401، validation 422، مش موجود 404، كلهم JSON.
