# شرح رفع وحفظ الملفات في إطار عمل Laravel

يوضح هذا الدليل كيفية استقبال ملف مرفوع من المستخدم في **Laravel**، وتخزينه على السيرفر، ثم حفظ مساره في قاعدة البيانات بشكل آمن.

---

## 1. الكود الكامل لدالة الحفظ (`store`)

```php
use App\Models\ReportDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

public function store(Request $request)
{
    // 1. التحقق من صحة البيانات والملف المرفوع
    $data = $request->validate([
        'report_id' => 'required|exists:reports,id',
        'document'  => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // بحد أقصى 5 ميجابايت
    ]);

    // 2. تخزين الملف على السيرفر والحصول على مساره
    $path = $request->file('document')->store('report_documents', 'public');

    // 3. حفظ بيانات السجل ومسار الملف في قاعدة البيانات
    $reportDocument = ReportDocument::create([
        'report_id'     => $data['report_id'],
        'document_path' => $path,
    ]);

    // 4. إرجاع استجابة JSON بنجاح الإنشاء (201 Created)
    return response()->json($reportDocument, 201);
}
```

---

## 2. تفصيل سطر تخزين الملف

```php
$path = $request->file('document')->store('report_documents', 'public');
```

| الجزء البرمجي | الوظيفة |
| :--- | :--- |
| **`$request->file('document')`** | يلتقط الملف المرفوع من طلب HTTP والذي أُرسل تحت اسم الحقل `'document'` (يعيد كائن `UploadedFile`). |
| **`->store(...)`** | ينقل الملف من مجلد الرفع المؤقت إلى موقع التخزين الدائم، ويولّد له اسماً عشوائياً فريداً (Hash) مع الحفاظ على الامتداد الأصلي لتجنب تضارب الأسماء. |
| **`'report_documents'`** | اسم المجلد الفرعي الذي سيُحفظ بداخله الملف (يتم إنشاؤه تلقائياً إذا لم يكن موجوداً). |
| **`'public'`** | اسم قرص التخزين (Disk) المعرّف في `config/filesystems.php`، ويحفظ الملف فعلياً في المسار:<br>`storage/app/public/report_documents/` |
| **`$path = ...`** | يخزن المسار النسبي للملف المحفوظ داخل المتغير، مثل:<br>`"report_documents/x8K9mP2qL1vN4zR7.pdf"` |

---

## 3. تفصيل سطر الحفظ في قاعدة البيانات

```php
$reportDocument = ReportDocument::create([
    'report_id'     => $data['report_id'],
    'document_path' => $path,
]);
```

* **`ReportDocument::create(...)`**: ينشئ سجلاً جديداً في جدول `report_documents` ويدرج البيانات فوراً مع حقلي `created_at` و `updated_at`.
* **الحماية (`$fillable`)**: تأكد من إضافة الحقول المسموح بحفظها داخل ملف الموديل `app/Models/ReportDocument.php`:

```php
protected $fillable = [
    'report_id',
    'document_path',
];
```

---

## 4. خطوة إضافية لعرض الملفات عبر الرابط (URL)

> **في مشروعنا ما نستعملوش الطريقة هذي** لصور ووثائق التقارير: هذي أدلة، فتتحفظ في قرص `local` الخاص، وتنفتح بس من الـ API بعد التوكن والصلاحيات. شوف [المشكلة 021](../problems/021-report-files-public.md). الشرح تحت للملفات العامة بس (زي صورة شعار).

لكي يتمكن المتصفح أو تطبيق الموبايل من الوصول إلى الملفات المحفوظة في قرص `'public'`، شغّل الأمر التالي مرة واحدة لإنشاء رابط رمزي (Symbolic Link) بين مجلد `storage` ومجلد `public`:

```bash
php artisan storage:link
```

بعد ذلك، يمكنك استخراج الرابط الكامل للملف في أي مكان داخل المشروع عبر:

```php
$url = Storage::url($path);
// النتيجة: http://your-domain.com/storage/report_documents/x8K9mP2qL1vN4zR7.pdf
```