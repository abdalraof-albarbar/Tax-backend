# شرح الـ parameters والقيم

الملفات هذي تشرح **كل parameter** في الدوال اللي نستعملوها مع الملفات المرفوعة: شن معناه، شن القيم اللي يقبلها، وشن القيمة اللي اخترناها في المشروع وليش.

> الكود المشروح هنا جاي من [PR 23](https://github.com/abdalraof-albarbar/Tax-backend/pull/23) (الصور والوثائق الخاصة). لو PR 23 لسه ما اندمجش، `ServesReportFiles` و`reportFileResponse()` مش موجودين في `main`.

| # | الملف | شن فيه |
|---|---|---|
| 1 | [01-disks.md](01-disks.md) | الأقراص (disks) في `config/filesystems.php`: كل مفتاح وقيمه، `local` و`public` وين يشيروا عندنا، وكيف تزيد قرص جديد (sftp أو مجلد ثاني) |
| 2 | [02-file-response.md](02-file-response.md) | `reportFileResponse()` و`Storage::disk()->response()`: الأربع parameters (`$path` و`$name` و`$headers` و`$disposition`)، و`inline` مقابل `attachment`، و`X-Content-Type-Options` |
| 3 | [03-cache.md](03-cache.md) | الكاش: نسخة المتصفح، والسيرفرات اللي في النص (proxy وCDN)، وكل قيمة في `Cache-Control`، وليش اخترنا `private, no-store` |

## الكود اللي نشرحوه

```php
// app/Http/Controllers/Concerns/ServesReportFiles.php (PR 23)
private const REPORT_FILES_DISK = 'local';

private function reportFileResponse(?string $path): StreamedResponse
{
    $disk = Storage::disk(self::REPORT_FILES_DISK);

    abort_if($path === null || ! $disk->exists($path), 404, 'File not found');

    return $disk->response($path, null, [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);
}
```

كل سطر فيه parameter، وكل parameter عنده ملف يشرحه:
- `'local'` ← [01-disks.md](01-disks.md)
- `response($path, null, [...])` ← [02-file-response.md](02-file-response.md)
- `'Cache-Control' => 'private, no-store'` ← [03-cache.md](03-cache.md)
- `'X-Content-Type-Options' => 'nosniff'` ← [02-file-response.md](02-file-response.md#x-content-type-options-nosniff)
