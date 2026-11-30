# 010: أي مستخدم مسجّل يقدر يدير المستخدمين

الحالة: ⏳ مفتوحة · الخطورة: عالية · الملف: `routes/react.php`

## شن المشكلة
`Route::apiResource("/users", UserController::class)` عليها `auth:sanctum` بس، وما فيش فحص للـ `role`.

## ليش تأثر
توكن Sanctum مش مربوط برابط التطبيق، فالمفتش يقدر يستعمل توكنه على `/api/react/users` ويشوف المشرفين ويمسحهم.

## كيف تتصلح
middleware `EnsureRole` على المجموعة، و`UserPolicy` باش المشرف يدير المفتشين بس.
الشرح في [../docs/14-middleware.html](../docs/14-middleware.html).

## الحل (تكتبه لما تصلّحها)
- ✅ `routes/react.php`: كل روابط المستخدمين داخل `auth:sanctum` و`role:supervisor,admin`، وإضافة المشرف `role:admin`.
- ⏳ باقي: المشرف لسا يقدر يعدّل ويمسح أي حساب (حتى الأدمن). يحتاج `UserPolicy`.
