# 014: مسح مستخدم عنده صف في `employees` يطلع 500

الحالة: ⏳ مفتوحة / الخطورة: متوسطة / الملف: `app/Http/Controllers/UserController.php` (`destroy`)

## شن المشكلة
`employees.user_id` مربوط بـ `users` بدون `onDelete`. فمسح المستخدم يطلع **500** (جُربت يوم 2026-11-30 على SQLite وعلى PostgreSQL 18.3 محلي).

على PostgreSQL: `SQLSTATE[23503] violates foreign key constraint "employees_user_id_foreign"`.
والتوكنات **تنمسح قبل** ما يفشل المسح، فالمستخدم يقعد موجود لكن مطلّع من أجهزته.

التسجيل توا ما ينشئش صف في `employees`، فالمشكلة تبان لما تبدا تعبّي الجدول.
على السيرفر يوم 2026-11-30: صفر مستخدمين مربوطين بموظف.
الشرح المفصّل: [19-problems-explained.html](../docs/19-problems-explained.html)

## ليش تأثر
الأدمن يشوف `Server Error` بدون سبب واضح.

## كيف تتصلح (مقترح)
- الموظف عنده زيارات وتقارير، فالأفضل **إيقافه** (`is_active: false`) بدل المسح.
- و`destroy` ترفض برسالة واضحة (409) لو عنده صف `employees`، قبل ما تمسح التوكنات.

## الحل (تكتبه لما تصلّحها)
