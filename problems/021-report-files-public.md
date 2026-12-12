# 021: صور ووثائق التقارير تنفتح بدون تسجيل دخول

الحالة: ✅ محلولة في PR v35-private-report-files (2026-12-12) / الخطورة: عالية / الملفات: `ReportPhotoController` و`ReportDocumentController` و`InspectorReportController` و`Dockerfile.laravel-backend` و`docker-compose.yml`

## شن المشكلة
- الـ 3 controllers كانوا يحفظوا بـ `store('report_photos', 'public')` و`store('report_documents', 'public')`، يعني في `storage/app/public`.
- `Dockerfile.laravel-backend` كان يعمل الرابط `public/storage ← storage/app/public`، و`php artisan serve` يخدم أي ملف داخل `public/` كما هو، **قبل** ما يوصل لـ Laravel: بدون `auth:sanctum` وبدون `role` وبدون `visibleTo`.
- فأي حد عنده الرابط `http://السيرفر/storage/report_photos/<الاسم>.jpg` يفتح الملف، والرابط ما يوقفش أبداً (حتى بعد ما المشرف يتنقل أو التقرير يتمسح من الداتا بيس، لو الملف قعد).

## ليش تأثر
- الصور والوثائق هي أدلة التفتيش الضريبي: فواتير، رخص، صور محل. فيها أسماء وأرقام ضريبية ومبالغ.
- الرابط يتسرّب بسهولة: screenshot، نسخ ولصق، سجل المتصفح، أو الـ JSON نفسه (`photo_url` يبيّن المسار، وكل اللي ناقص هو `/storage/` قدامه).
- `visibleTo` اللي في PR 19 كان يحمي **الصف** في الداتا بيس، والملف نفسه كان مفتوح.

## الحل
- الملفات ولت تتحفظ في القرص الخاص `local` (`storage/app`)، وما فيش رابط `public/storage`.
- الملف ينفتح بس من روابط تمر على التوكن والصلاحيات:
  - React: `GET /api/react/report-photos/{id}/file` و`GET /api/react/report-documents/{id}/file` (نفس `visibleTo` متاع `show`).
  - Flutter: `GET /api/flutter/visits/{visit}/report/photos/{id}/file` و`.../documents/{id}/file` (الزيارة متاع المفتش، والملف من تقريرها).
- الرد `inline` مع `Cache-Control: private, no-store` و`X-Content-Type-Options: nosniff`.
- الملفات القديمة: الـ volume `laravel_storage` ولى مربوط بـ `storage/app` بدل `storage/app/public`، فنفس الملفات تظهر في المكان الجديد والمسارات في الداتا بيس ما تتغيرش. ما فيش migration.
- على جهاز التطوير (بدون Docker) انقل الملفات القديمة مرة وحدة:
  `mv storage/app/public/report_photos storage/app/public/report_documents storage/app/` وامسح `public/storage` لو عملت `storage:link`.
