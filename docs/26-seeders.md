# 26. Seed data (Seeders)

## شنو هي
- **Migration** تبني **شكل** الجداول (الأعمدة والمفاتيح)، والجداول تطلع فاضية.
- **Seeder** تعبّي الجداول ببيانات جاهزة.

مثال: بعد `migrate:refresh` كل شي يتمسح، حتى الأدمن. الـ seeder يرجّعلك المناطق وأنواع المخالفات والأدمن بأمر واحد.

## نوعين من البيانات
| النوع | شنو | وين |
|---|---|---|
| **بيانات مرجعية** | لازم تكون موجودة دايماً: المناطق (`regions`)، أنواع المخالفات (`violation_types`)، أول أدمن | `DatabaseSeeder` |
| **بيانات تجريبية** | للتجربة بس: مشرف ومفتش ومنشأة وزيارة | `DemoDataSeeder` (ما يتشغلش لوحده) |

## الملفات (في `database/seeders`)
| الملف | شنو يدير |
|---|---|
| `RegionSeeder` | 10 مناطق |
| `ViolationTypeSeeder` | 5 أنواع مخالفات |
| `AdminSeeder` | أدمن واحد، إيميله وكلمة سره من `.env` |
| `DemoDataSeeder` | مشرف `SUP-001` ومفتش `INS-001` تحته، ومنشأة `TAX-0001`، وزيارة |
| `DatabaseSeeder` | ينادي الثلاثة الأولى بالترتيب (الـ DemoDataSeeder مش فيهم) |

كل واحد تقدر تعدل أسماءه (المناطق والمخالفات) حسب شغلك.

## كلمة السر في `.env`
الـ seeders ما تحطش كلمة سر في الكود. تحط في `.env` (مش `.env.example`):
```
SEED_ADMIN_EMAIL=الإيميل اللي تبيه للأدمن
SEED_PASSWORD=كلمة السر
```
- لو ناقصين، الـ seeder يوقف برسالة واضحة (`SEED_PASSWORD is not set in .env`)، وما يحطش قيمة افتراضية.
- نفس `SEED_PASSWORD` تستعمله المستخدمين التجريبيين (`supervisor@demo.test` و`inspector@demo.test`).
- القيم تتقرا من `config/seed.php`.

## الأوامر
```powershell
php artisan db:seed                                   # المرجعية + الأدمن
php artisan db:seed --class=DemoDataSeeder            # بيانات تجريبية (للتطوير بس)
php artisan migrate:refresh --seed                    # امسح كل شي، وابني من جديد، وعبّي
```

## ليش نقدر نشغلها أكثر من مرة
كل seeder يفحص أولاً: لو الصف موجود يتخطاه. يعني تشغيله مرتين ما يكرر شي.

## ليش `forceCreate` ومش `create`
`create` يشتغل بس على الأعمدة اللي في `$fillable` (حماية mass assignment). بعض الأعمدة (مثل `role`) مقصود ما تكونش فيه، فنستعمل `forceCreate` اللي يتجاوزها. والـ seeder كود إحنا نتحكم فيه، مش بيانات جاية من مستخدم.

## الترتيب مهم (الـ foreign keys)
الصف اللي يشير لصف ثاني لازم الثاني يكون موجود قبله:
```
regions ──► employees ──► visits
users   ──► employees
businesses ───────────► visits
```
عشان هذا `DemoDataSeeder` يسوي المستخدمين، بعدين الموظفين (المشرف أول)، بعدين المنشأة، بعدين الزيارة. وفي `DatabaseSeeder` المناطق قبل أي شي يعتمد عليها.

## `DemoDataSeeder` يرفض يشتغل في production
```php
if (app()->environment('production')) { throw ... }
```
