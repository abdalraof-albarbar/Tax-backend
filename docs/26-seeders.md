# 26. الـ seeder متاع المستخدم (الأدمن)

## شنو هو الـ seed
- **Migration** تبني **شكل** الجداول، والجداول تطلع فاضية.
- **Seeder** تعبّي الجداول ببيانات.

عندنا seeder واحد: `AdminSeeder`، يعمل **أول أدمن**. نحتاجه لأن `migrate:refresh` يمسح كل شي، وبدون أدمن ما تقدر تسجل دخول ولا تضيف مشرفين.

## الملفات اللي تهمنا
| الملف | دوره |
|---|---|
| `.env` | يحمل القيم السرية: `SEED_ADMIN_EMAIL` و`SEED_PASSWORD` (مش في git) |
| `.env.example` | قالب فاضي يوري الأسماء المطلوبة (في git، بدون قيم) |
| `config/seed.php` | يقرا القيم من `.env` ويحطها في اسم نقدر نناديه: `config('seed.email')` |
| `database/seeders/AdminSeeder.php` | ياخذ القيمتين ويعمل المستخدم |
| `database/seeders/DatabaseSeeder.php` | الباب الرئيسي: ينادي `AdminSeeder` |

## `config/seed.php` خطوة خطوة
```php
return [
    'email'    => env('SEED_ADMIN_EMAIL'),
    'password' => env('SEED_PASSWORD'),
];
```
1. **`.env`** فيه سطر: `SEED_PASSWORD=abc`.
2. **`env('SEED_PASSWORD')`** تقرا السطر هذا من `.env`.
3. **الملف يرجّع مصفوفة**، ومفتاحها `password`. Laravel يسمّي الملف `seed` (من اسمه).
4. في أي مكان تكتب **`config('seed.password')`**: `seed` اسم الملف، و`password` المفتاح. ترجعلك `abc`.

الرسمة:
```
.env  ──env()──►  config/seed.php  ──config('seed.password')──►  AdminSeeder
(القيمة)          (يسميها ويعبّيها)                               (يستعملها)
```

### ليش ما نقراش `env()` مباشرة في الـ seeder؟
Laravel يقول: `env()` يتنادى **داخل ملفات `config/` بس**. السبب: في production نعمل `php artisan config:cache`، وبعدها Laravel ما يقراش `.env` أبداً، فـ `env()` برا `config/` ترجع `null`. أما `config('seed.password')` تشتغل دايماً.

### ليش في ملف config وما نكتبهاش في الكود؟
كلمة السر ما تنكتبش في كود ينرفع على GitHub (ريبو public). كلها في `.env` اللي git يتجاهله.

## `AdminSeeder` خطوة خطوة
```php
$email    = config('seed.email')    ?: throw new RuntimeException('SEED_ADMIN_EMAIL is not set in .env');
$password = config('seed.password') ?: throw new RuntimeException('SEED_PASSWORD is not set in .env');
```
1. يقرا الإيميل وكلمة السر. لو واحد منهم ناقص يوقف **برسالة واضحة** (ما فيش قيمة افتراضية).
```php
if (User::where('email', $email)->exists()) { return; }
```
2. لو الأدمن موجود يتخطى. تشغيله أكثر من مرة ما يكرر شي.
```php
User::forceCreate([... 'role' => 'admin', 'must_change_password' => true]);
```
3. يخلق المستخدم. `forceCreate` لأن `role` مش في `$fillable` (مقصود). وكلمة السر تتشفر لوحدها بسبب `'password' => 'hashed'` في `User`.

## الأوامر
حط القيمتين في `.env`، وبعدين:
```powershell
php artisan db:seed
```
أو مع المسح وإعادة البناء:
```powershell
php artisan migrate:refresh --seed
```
