# 018: قواعد الـ validate في الـ controllers ما تطابقش أعمدة الجداول

الحالة: ✅ محلولة (2026-12-06، جُرب على SQLite، و`Report::store` على PostGIS ما اتجربش) / الخطورة: عالية / الملفات: `Region` و`Business` و`Employee` و`Report` و`ReportPhoto` و`ReportDocument` (`app/Http/Controllers`)

## شن المشكلة
جُربت على SQLite في الذاكرة (مش على السيرفر):
- الحقول في `validate` مش أعمدة الجداول: `Region` فيه `code` (ما فيش)، و`Business` فيه `address` و`phone`، و`Employee` فيه `position` و`salary`، و`Report` فيه `name` و`description`. الجدول: [27-crud-controllers.html](../docs/27-crud-controllers.html).
- الـ Models ما فيهاش `$fillable` (مشكلة [003](003-models-missing-settings.md))، فـ `Model::create($data)` يطلع 500: `Add [name] to fillable property`.
- `exists:reports,id`: العمود اسمه `report_id`.
- `orderBy('id')` في `index`: العمود `id` ما موجودش. SQLite يسكت، وPostgreSQL المفروض يطلّع 500 (ما اتجربش).
- `ReportPhotoController` ما فيهش `use Illuminate\Support\Facades\Storage`، و`ReportDocumentController` فيه `use App\Http\Controllers\Storage` (غلط).
- الملفات تتحفظ في `photo_path` و`document_path`، والأعمدة `photo_url` و`document_url`.
- `unique:regions,code` في الـ update يرفض نفس القيمة للصف نفسه.

## ليش تأثر
الـ `store` ما يخدمش لأي جدول من اللي فوق، والـ update للملفات يطيح.

## كيف تتصلح (اتطبق)
- غيّر الأسماء لأعمدة الـ migration، وزيد `$fillable` لكل Model.
- `exists:reports,report_id`، و`orderBy('<pk>')` بالمفتاح الحقيقي.
- `use Illuminate\Support\Facades\Storage;` وأعمدة `photo_url` و`document_url`.
- `Rule::unique('regions', 'name')->ignore($region)` في الـ update.
