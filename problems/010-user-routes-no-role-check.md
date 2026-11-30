# 010: أي مستخدم مسجّل يقدر يدير المستخدمين

الحالة: ✅ محلولة · الخطورة: عالية · الملف: `routes/react.php`

## شن المشكلة
`Route::apiResource("/users", UserController::class)` عليها `auth:sanctum` بس، وما فيش فحص للـ `role`.

## ليش تأثر
توكن Sanctum مش مربوط برابط التطبيق، فالمفتش يقدر يستعمل توكنه على `/api/react/users` ويشوف المشرفين ويمسحهم.

## كيف تتصلح
middleware `EnsureRole` على المجموعة، و`UserPolicy` باش المشرف يدير المفتشين بس.
الشرح في [../docs/14-middleware.html](../docs/14-middleware.html).

## الحل (تكتبه لما تصلّحها)
- `routes/react.php`: العرض `role:supervisor,admin`، والإضافة والتعديل والمسح `role:admin`.
- `app/Policies/UserPolicy.php`: المشرف يشوف المفتشين بس، والأدمن ما يمسحش روحه.
