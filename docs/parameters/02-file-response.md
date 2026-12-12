# 2. `reportFileResponse()` و`Storage::disk()->response()`

[← الرجوع للفهرس](README.md)

## الدالة متاعنا

```php
// app/Http/Controllers/Concerns/ServesReportFiles.php (PR 23)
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

| parameter | النوع | شن هو |
|---|---|---|
| `$path` | `?string` | المسار المحفوظ في الداتا بيس، زي `report_photos/xyz.jpg` (عمود `photo_url` أو `document_url`). يتحسب من `root` القرص، يعني على `local` الملف الحقيقي في `storage/app/report_photos/xyz.jpg`. نوعه `?string` لأن العمود ممكن يكون `null`، وساعتها نرجعوا 404 بدل ما يطيح الكود |

الدالة ما تتحققش من الصلاحية. اللي يتحقق هو الـ controller قبلها:
- React: `ReportPhoto::visibleTo($request->user())->findOrFail($id)`
- Flutter: `$this->reportForVisit($request, $visit)->photos()->findOrFail($reportPhoto)`

لو الصف مش متاع المستخدم، `findOrFail` يرجع 404 وما نوصلوش للدالة أصلا.

`abort_if(..., 404, 'File not found')` يغطي حالة: الصف موجود في الداتا بيس لكن الملف مش على القرص (انمسح، أو الـ volume تبدل). من غيرها Laravel يرمي exception ويرجع 500.

## `Storage::disk(...)->response()` وparameters متاعها

التوقيع من كود Laravel (`FilesystemAdapter.php`):

```php
public function response($path, $name = null, array $headers = [], $disposition = 'inline')
```

الدالة ترجع `StreamedResponse`: يعني الملف ما يتقريش كامل في الذاكرة، يتبعث قطعة قطعة من القرص للعميل (`readStream` و`fpassthru`). مهم للوثائق الكبيرة.

### 1. `$path`

نفس المسار فوق، نسبة لـ `root` القرص.

### 2. `$name` (عندنا `null`)

اسم الملف اللي يشوفه المستخدم لما يحفظ الملف.

| القيمة | النتيجة |
|---|---|
| `null` | Laravel ياخذ `basename($path)`، يعني `xyz.jpg` |
| `'invoice-TN-100.pdf'` | المتصفح يقترح الاسم هذا لما يحفظ |

Laravel كمان يحسب نسخة ASCII من الاسم (`fallbackName`) للمتصفحات القديمة اللي ما تفهمش الحروف العربية، ويحط الاثنين في الهيدر: `filename=` بالنسخة ASCII و`filename*=utf-8''...` بالاسم الأصلي مشفّر. المتصفحات الجديدة تستعمل الثاني.

حطينا `null` لأن الاسم المحفوظ عشوائي (من `store()`) وما فيه حتى معلومة، وما نبوش نطلعوا اسم الملف الأصلي اللي رفعه المفتش.

### 3. `$headers` (عندنا مصفوفة بهيدرين)

أي هيدر تحطه هنا يطلع في الرد. Laravel يزيد وحده ثلاثة لو ما حطيتهمش:

| الهيدر | قيمته الافتراضية | تقدر تبدلها؟ |
|---|---|---|
| `Content-Type` | `$disk->mimeType($path)`، مثلا `image/jpeg` أو `application/pdf` | نعم، حطها في `$headers` (`??=` يعني يحطها بس لو مش موجودة) |
| `Content-Length` | `$disk->size($path)` بالبايت | نعم بنفس الطريقة |
| `Content-Disposition` | من `$disposition` و`$name` | نعم، ولو حطيته في `$headers` Laravel يتجاهل `$name` و`$disposition` كاملين |

الهيدرين اللي زدناهم:
- `'Cache-Control' => 'private, no-store'`: شرحه كامل في [03-cache.md](03-cache.md).
- `'X-Content-Type-Options' => 'nosniff'`: شرحه تحت.

### 4. `$disposition` (عندنا الافتراضي `'inline'`)

يقول للمتصفح شن يدير بالملف:

| القيمة | شن يصير في المتصفح | متى نستعملوها |
|---|---|---|
| `'inline'` | يعرض الملف داخل الصفحة أو التاب لو يعرف يعرضه (صور، PDF، فيديو). لو ما يعرفش، ينزله | عندنا: لوحة React والتطبيق يعرضوا الصورة والـ PDF مباشرة |
| `'attachment'` | ينزله ديما ويطلع نافذة الحفظ، حتى لو يعرف يعرضه | لو نبوا زر "تحميل" |

في الهيدر يطلع هكي:

```
Content-Disposition: inline; filename=xyz.jpg
Content-Disposition: attachment; filename=xyz.jpg
```

ولو نبوا تحميل مباشر، Laravel عنده دالة جاهزة:

```php
$disk->download($path, 'evidence.jpg', $headers);
// هي نفسها:
$disk->response($path, 'evidence.jpg', $headers, 'attachment');
```

التطبيق (Flutter) ما يهمهش الهيدر هذا، ياخذ البايتات ويعرضها. الفرق يبان في المتصفح بس.

## `X-Content-Type-Options: nosniff`

المتصفحات عندها عادة اسمها **MIME sniffing**: لو الملف جا بـ `Content-Type` معين، المتصفح ممكن يقرا أول البايتات ويقرر بنفسه إنه نوع ثاني. مثلا ملف جاي `image/jpeg` لكن جواه HTML وجافاسكربت، المتصفح القديم ممكن يقرر "هذا HTML" ويشغّل السكربت.

هذا خطر عندنا لأن المفتش يرفع ملفات، والرفع ممكن يتحايل عليه (اسم `.jpg` ومحتوى ثاني). لو الملف انفتح كـ HTML من نفس الدومين متاع الـ API، السكربت يشتغل كأنه من موقعنا.

| القيمة | المعنى |
|---|---|
| `nosniff` | القيمة الوحيدة الموجودة. تقول للمتصفح: "التزم بالـ `Content-Type` اللي بعثته، ما تخمنش". لو الملف `text/html` جاي بـ `image/jpeg`، يعرضه كصورة (ويفشل) وما يشغلش أي سكربت |
| (الهيدر مش موجود) | المتصفح حر يخمن |

ما فيش قيمة ثانية، والهيدر ما يأثرش على الملفات السليمة.

## الهيدرات اللي طلعت في التجربة

في تجربة PR 23 (مشرف A يطلب صورة تقرير يخصه) الرد كان `200` وفيه الهيدرات هذي (اسم الملف هنا مثال):

```
Content-Type: image/jpeg
Content-Disposition: inline; filename=xyz.jpg
Cache-Control: no-store, private
X-Content-Type-Options: nosniff
```

(Laravel يرتب قيم `Cache-Control` أبجديا، فـ `private, no-store` تطلع `no-store, private`. المعنى واحد.)

ونفس الطلب بتوكن مشرف ثاني رجع `404`، وبدون توكن `401`.
