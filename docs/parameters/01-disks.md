# 1. الأقراص (disks) في `config/filesystems.php`

[← الرجوع للفهرس](README.md)

## شن هو القرص؟

القرص في Laravel هو **اسم** نعطوه لمكان نحفظوا فيه الملفات. لما نكتبوا:

```php
Storage::disk('local')->put('report_photos/a.jpg', $contents);
```

الكلمة `'local'` مش مجلد، هي مفتاح في مصفوفة `disks` في `config/filesystems.php`. Laravel يمشي للمفتاح هذا، يقرا إعداداته (وين الملفات، وكيف يوصلها)، ويحفظ الملف هناك.

يعني تقدر تسمي القرص أي اسم تبيه، المهم يكون موجود كمفتاح في `disks`.

```mermaid
flowchart LR
    A["Storage::disk('local')"] --> B["config/filesystems.php<br/>disks.local"]
    B --> C["driver: local<br/>root: storage/app"]
    C --> D["/var/www/html/storage/app/report_photos/a.jpg"]
```

## الأقراص الموجودة عندنا الآن

هذا الإعداد الحقيقي في المشروع:

```php
'default' => env('FILESYSTEM_DISK', 'local'),

'disks' => [
    'local' => [
        'driver' => 'local',
        'root' => storage_path('app'),
        'throw' => false,
    ],

    'public' => [
        'driver' => 'local',
        'root' => storage_path('app/public'),
        'url' => env('APP_URL').'/storage',
        'visibility' => 'public',
        'throw' => false,
    ],

    's3' => [
        'driver' => 's3',
        'key' => env('AWS_ACCESS_KEY_ID'),
        // ...
    ],
],

'links' => [
    public_path('storage') => storage_path('app/public'),
],
```

| القرص | وين يحفظ (داخل الكونتينر) | ينفتح من المتصفح مباشرة؟ |
|---|---|---|
| `local` | `/var/www/html/storage/app` | لا. مافيش أي رابط يوصله، لازم كود Laravel يقرا الملف ويرجعه |
| `public` | `/var/www/html/storage/app/public` | نعم لو فيه الـ symlink `public/storage` (اللي يديره `php artisan storage:link`). أي حد عنده الرابط `APP_URL/storage/...` يفتحه بدون تسجيل دخول |
| `s3` | bucket في Amazon S3 أو خدمة متوافقة معاه | حسب إعداد الـ bucket. ومش مستعمل عندنا، والـ package متاعه مش منصّب |

`'default' => env('FILESYSTEM_DISK', 'local')` معناها لو كتبت `Storage::put(...)` بدون `disk()`، يستعمل القرص اللي في `FILESYSTEM_DISK` (عندنا في `.env.example` قيمته `local`).

في PR 23 الصور والوثائق صاروا على `local`، والكود يقرا الاسم من ثابت واحد:

```php
private const REPORT_FILES_DISK = 'local';
```

فلو بكره بدلنا مكان الحفظ، نبدلوا السطر هذا بس.

## كل مفتاح في إعداد القرص وشن قيمه

| المفتاح | شن يعني | القيم الممكنة |
|---|---|---|
| `driver` | نوع المكان (Laravel يختار الكود اللي يتعامل معاه حسبه) | `local` (مجلد على نفس السيرفر)، `ftp`، `sftp`، `s3`، أو driver مخصص تسجله بـ `Storage::extend()` |
| `root` | المجلد الأساسي. أي مسار تعطيه للقرص يتحسب من هنا | أي مسار. `storage_path('app')` يعني `storage/app` داخل المشروع |
| `url` | الرابط الأساسي اللي يرجعه `Storage::disk(...)->url($path)` | نص. في `public` هو `APP_URL/storage`. لو مش موجود، `url()` ما يعطيش رابط صالح |
| `visibility` | صلاحيات الملف على مستوى نظام الملفات | `public` (الملف يقراه أي مستخدم على السيرفر، 0644) أو `private` (صاحبه بس، 0600). **ما تعنيش** إن الملف ينفتح من الانترنت أو لا، اللي يقرر هذا هو الـ symlink والراوت |
| `throw` | لو صار خطأ في الكتابة أو القراية، يرمي exception ولا يرجع `false` بهدوء | `true` أو `false` (عندنا `false`) |
| `permissions` | صلاحيات الملفات والمجلدات بالأرقام (لـ driver `local`) | مثلا `['file' => ['public' => 0644, 'private' => 0600], 'dir' => [...]]` |
| `serve` | يخلي Laravel 11+ يعمل راوت `/storage/...` للقرص هذا بروابط موقّعة مؤقتة | `true` أو `false`. ما استعملناهوش، لأن الصلاحية عندنا مش "معاه رابط ولا لا"، هي "هل التقرير هذا يخصه" |

## نزيدوا قرص جديد بأي اسم

### مثال 1: مجلد ثاني على نفس السيرفر

```php
'disks' => [
    // ...
    'evidence' => [
        'driver' => 'local',
        'root' => storage_path('app/evidence'),
        'throw' => false,
    ],
],
```

وبعدها في الكود:

```php
private const REPORT_FILES_DISK = 'evidence';
```

انتبه لحاجتين:
1. الملفات القديمة اللي في `storage/app/report_photos` ما تنتقلش وحدها. المسار المحفوظ في الداتا بيس (`report_photos/a.jpg`) يتحسب من `root` القرص الجديد، فلازم تنقل الملفات للمجلد الجديد.
2. في الدوكر، الـ volume `laravel_storage` مركّب على `storage/app` كامل، فأي مجلد تحته (زي `storage/app/evidence`) يبقى بعد إعادة البناء. لو حطيت `root` برا `storage/app`، لازم volume جديد في `docker-compose.yml` وإلا الملفات تضيع مع كل deploy.

### مثال 2: سيرفر ثاني عن طريق `sftp`

```php
'evidence_sftp' => [
    'driver' => 'sftp',
    'host' => env('SFTP_HOST'),
    'username' => env('SFTP_USERNAME'),
    'password' => env('SFTP_PASSWORD'),
    // أو بدل الباسورد مفتاح:
    // 'privateKey' => env('SFTP_PRIVATE_KEY'),
    'port' => env('SFTP_PORT', 22),
    'root' => env('SFTP_ROOT', '/files'),
    'timeout' => 30,
    'throw' => false,
],
```

لكن `sftp` **ما يخدمش عندنا الآن**: Laravel يحتاج package اسمه `league/flysystem-sftp-v3`، وفي `composer.lock` منصّب بس `league/flysystem` و`league/flysystem-local`. نفس الشي لـ `ftp` (`league/flysystem-ftp`) و`s3` (`league/flysystem-aws-s3-v3`). لو نبوا واحد منهم، لازم:

```bash
composer require league/flysystem-sftp-v3
```

وبعدها الباقي في الكود ما يتبدلش: `Storage::disk('evidence_sftp')->put(...)` و`->response(...)` و`->delete(...)` كلهم نفس الشي. هذي الفايدة من فكرة الأقراص: الكود يتعامل مع **اسم**، والإعداد يقرر وين.

## ليش `public` كانت مشكلة (المشكلة 1)؟

`public` بروحها ما فيهاش عيب. المشكلة إن الـ Dockerfile كان يدير symlink من `public/storage` لـ `storage/app/public`، وأي ملف في `public/` يرجعه السيرفر **قبل** ما يوصل الطلب لـ Laravel. يعني لا Sanctum ولا `visibleTo()` يشتغلوا، واللي عنده الرابط يشوف صورة الدليل.

بعد PR 23: الملفات على `local`، والـ symlink شلناه، والطريقة الوحيدة توصل للملف هي راوت `/file` اللي يتحقق من التوكن ومن إن التقرير يخص المستخدم. الشرح الكامل في [../../problems/021-report-files-public.md](../../problems/021-report-files-public.md) (موجود في PR 23).
