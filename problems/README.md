# المشاكل (problems)

كل مشكلة نلقاها في المشروع تنحفظ هنا في ملف خاص بيها.
لما تصلّحها، غيّر حالتها لـ ✅ وزيد تحت "الحل" شن درت.

| # | المشكلة | الخطورة | الحالة |
|---|---|---|---|
| 001 | [أعمدة users اختيارية (nullable)](001-users-nullable-columns.md) | عالية | ✅ محلولة |
| 002 | [جدول التوكنز ناقص، وتسجيل الدخول ما يخدمش](002-missing-tokens-table.md) | عالية | ✅ محلولة |
| 003 | [الـ Models ناقصة إعدادات](003-models-missing-settings.md) | عالية | ⏳ مفتوحة |
| 004 | [.env متصل بداتا بيس السيرفر](004-env-points-to-server-db.md) | عالية | ⏳ مفتوحة |
| 005 | [route تجريبي فيه كلمة سر نص عادي](005-raw-sql-route-plain-password.md) | متوسطة | ✅ محلولة |
| 006 | [ما فيش seeder لأول مشرف](006-no-first-supervisor-seeder.md) | متوسطة | ✅ محلولة (AdminSeeder) |
| 007 | [أعمدة الـ FK بدون index](007-fk-columns-without-index.md) | منخفضة | ⏳ مفتوحة |
| 008 | [ملف schema_tables فاضي](008-empty-schema-tables-migration.md) | منخفضة | ⏳ مفتوحة |
| 009 | [إضافة intl مقفولة](009-intl-extension-disabled.md) | منخفضة | ⏳ مفتوحة |
| 010 | [أي مستخدم مسجّل يقدر يدير المستخدمين](010-user-routes-no-role-check.md) | عالية | ✅ محلولة |
| 011 | [اسم ملف الـ middleware بحروف صغيرة](011-middleware-file-name-case.md) | متوسطة | ✅ محلولة |
| 012 | [بدون `Accept: application/json` يطلع 500 أو 302](012-api-without-accept-header.md) | عالية | ✅ محلولة |
| 013 | [الإيميل يفرّق بين الحروف الكبيرة والصغيرة](013-email-case-sensitive.md) | - | ✅ مقصود، مش مشكلة |
| 014 | [مسح مستخدم عنده صف موظف يطلع 500](014-delete-user-with-employee.md) | متوسطة | ✅ محلولة |
| 015 | [رقم مستخدم مش رقم يطلع 500 على PostgreSQL](015-non-numeric-user-id.md) | متوسطة | ✅ محلولة |
| 016 | [403 أو 404 يبيّن أرقام المستخدمين](016-user-id-leak-before-role-check.md) | منخفضة | ⏳ مفتوحة |
| 017 | [وقت الـ login يبيّن لو الإيميل موجود](017-login-timing-reveals-email.md) | منخفضة | ✅ محلولة |
| 018 | [قواعد الـ validate ما تطابقش أعمدة الجداول](018-crud-validation-not-matching-schema.md) | عالية | ✅ محلولة |
| 019 | [الرابط التجريبي `/abdo` يطلع 500](019-flutter-abdo-route-500.md) | منخفضة | ✅ محلولة |
| 020 | [إيميل وكلمة سر الأدمن في `config/seed.php` وانرفعوا](020-seed-config-hardcoded-credentials.md) | عالية | ⏳ مفتوحة |
| 021 | [صور ووثائق التقارير تنفتح بدون تسجيل دخول](021-report-files-public.md) | عالية | ✅ محلولة |

## شكل ملف المشكلة
```
# رقم: عنوان المشكلة
الحالة / الخطورة / الملف
## شن المشكلة
## ليش تأثر
## كيف تتصلح
## الحل (تكتبه لما تصلّحها)
```
