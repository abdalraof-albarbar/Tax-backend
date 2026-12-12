# 019: الرابط التجريبي `/api/flutter/abdo` يطلع 500

الحالة: ✅ محلولة (2026-12-09) / الخطورة: منخفضة / الملف: `routes/flutter.php`

## شن المشكلة
```php
Route::get('/abdo', function ($request) { ... });
```
الـ closure فيها `$request` بدون type. Laravel يعبّي المعاملات من الـ type، فيطلع 500: `Too few arguments to function ...`. جُرب بتوكن مفتش.

كذلك الرابط داخل مجموعة `auth:sanctum` بس (بدون `role:inspector`)، فأي مستخدم مسجّل يقدر يناديه.

## كيف تتصلح
امسح `$request` (ما نحتاجوهاش)، أو اكتب `Request $request`. وخلّيه داخل مجموعة `role:inspector`، أو امسحه بعد التجربة.

## الحل
مسحنا `$request` من الـ closure (ما نحتاجوهاش): `function () { ... }`. جُرب بتوكن مفتش: 200 `Hello, abdo!`. الرابط لسه داخل `auth:sanctum` بس ومؤقت، وممكن يتمسح بعد التجربة.
