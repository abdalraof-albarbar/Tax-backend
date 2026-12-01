# 014: مسح مستخدم عنده صف في `employees` يطلع 500

الحالة: ✅ محلولة (2026-12-01) / الخطورة: متوسطة / الملف: `app/Http/Controllers/UserController.php` (`destroy`)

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

زيد فوق في الملف `use App\Models\Employee;` و `use Illuminate\Support\Facades\DB;`:
```php
Gate::authorize('delete', $user);

if (Employee::where('user_id', $user->id)->exists()) {
    return response()->json(['message' => 'This user is linked to an employee. Disable the account instead'], 409);
}

DB::transaction(function () use ($user) {
    $user->tokens()->delete();
    $user->delete();
});

return response()->noContent();
```
جُربت يوم 2026-12-01 على نسخة من الكود (SQLite): 409 والتوكنات ما انمسحتش، والمسح العادي 204.

## الحل
`destroy` ترفض لو المستخدم مربوط بموظف (ترجّع **403**، والأنسب 409)، ومسح التوكنات والمستخدم داخل `DB::transaction`.
جُربت على الكود الحالي (SQLite): مربوط بموظف 403 والتوكنات ما انمسحتش، والمسح العادي 204.
بدل المسح يتوقّف الحساب: `is_active: false`.
