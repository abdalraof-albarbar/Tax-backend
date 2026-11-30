# 011: اسم ملف الـ middleware بحروف صغيرة

الحالة: ✅ محلولة · الخطورة: متوسطة · الملف: `app/Http/Middleware/ensurerole.php`

## شن المشكلة
الملف والـ class اسمهم `ensurerole`، والمتعارف عليه `EnsureRole` (PascalCase).

## ليش تأثر
لو الكود ينادي `EnsureRole::class` والملف `ensurerole.php`، يخدم على Windows لأنه ما يفرقش بين الحروف،
ويطيح على سيرفر Linux بخطأ أن الـ class مش موجود.

## كيف تتصلح
الملف لسا فاضي (stub)، فامسحه واعمله من جديد:
```powershell
Remove-Item app\Http\Middleware\ensurerole.php
```
```powershell
php artisan make:middleware EnsureRole
```

## الحل (تكتبه لما تصلّحها)
انعمل الملف من جديد باسم `app/Http/Middleware/EnsureRole.php`.
