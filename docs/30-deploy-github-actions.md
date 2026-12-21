# 30. النشر التلقائي على السيرفر (GitHub Actions)

الملف: [`.github/workflows/deploy.yml`](../.github/workflows/deploy.yml)

## متى يشتغل
- أي `push` على `main` (يعني بعد دمج أي PR)، **إلا** لو التغيير كله في `docs/` أو `problems/` أو ملفات `.md`.
- يدوي من تبويب Actions في GitHub (`workflow_dispatch`).
- `concurrency`: لو اتدمج PRين ورا بعض، الثاني يستنى الأول ما يقطعوش.

## شنو يعمل على السيرفر (بـ SSH)
```bash
cd /home/abdo/tax-inspection-database-backend
git pull --ff-only origin main        # يسحب آخر كود، ويفشل لو في تعديل محلي بدل ما يدمج
docker compose config -q              # يتأكد إن ملف compose والمتغيرات سليمة
docker compose up -d --build laravel-backend
docker image prune -f                 # يمسح طبقات الصور القديمة
docker compose ps
```

## ليش `--build`
كود Laravel **ينسخ جوا الـ image** (`COPY . .` في `Dockerfile.laravel-backend`) وما فيش volume. يعني `git pull` لوحده يغير الملفات على السيرفر بس الـ container يقعد يشغل الكود القديم. هذا كان سبب إن `GET /api/react/regions` يرجّع 200 فاضي: الـ controllers القديمة (الفاضية) هي اللي شغالة.

## اللي لازم تعمله مرة وحدة
في GitHub: Settings ← Secrets and variables ← Actions ← New repository secret:

| الاسم | القيمة |
|---|---|
| `VPS_HOST` | عنوان السيرفر |
| `VPS_USER` | مستخدم SSH |
| `VPS_SSH_KEY` | المفتاح **الخاص** متاع مفتاح مخصص للنشر بس (والعام يتحط في `authorized_keys` على السيرفر) |

- المستودع public: الـ secrets ما توصلش لـ PRs جاية من fork، وما نستعملش `pull_request_target`.
- لا تحط المفتاح في أي ملف داخل المشروع.

## ملاحظات
- الـ migrations **ما تتشغلش تلقائياً**. لو ضفت migration جديد شغله بيدك: `docker compose exec laravel-backend php artisan migrate --force`.
- لو الـ workflow فشل (أحمر) الـ container القديم يقعد شغال، لأن `set -e` يوقف السكربت.

## الصور والوثائق المرفوعة
- `store('report_photos', 'local')` يحفظ الملف في `storage/app` **داخل الـ container**. وكل نشر يبني container جديد (`--build`)، فبدون حل الملفات تضيع وصفوف الداتا بيس تقعد تشير لملفات مش موجودة.
- الحل في `docker-compose.yml`: volume اسمه `laravel_storage` مربوط بـ `/var/www/html/storage/app`، فالملفات تبقى بعد أي نشر.
- الملفات **خاصة** ([المشكلة 021](../problems/021-report-files-public.md)): ما فيش رابط `public/storage`، فـ `/storage/report_photos/xxx.jpg` يرجّع 404. الملف ينفتح بس من الـ API بعد التوكن والصلاحيات: `GET /api/react/report-photos/{id}/file` أو `GET /api/flutter/visits/{visit}/report/photos/{id}/file` (والوثائق نفس الشي).
- قبل كذا الـ volume كان مربوط بـ `storage/app/public`. لما ربطناه بـ `storage/app`، نفس الملفات اللي فيه (`report_photos/...` و`report_documents/...`) ولّت في `storage/app/report_photos/...`، فالمسارات المحفوظة في الداتا بيس تشتغل زي ما هي، بدون نقل.
- `.dockerignore` فيه `storage/app/report_photos` و`storage/app/report_documents` باش ما تدخلش ملفات مرفوعة محلية في الـ image.
- أول نشر بعد التغيير ينشئ الـ volume فاضي. أي ملفات اترفعت قبل كده كانت داخل الـ container القديم وما تتنقلش.
- لو تبي تشوف الملفات على السيرفر: `docker volume inspect <project>_laravel_storage`.

## إعادة بناء القاعدة مع الحسابات
```bash
docker compose exec laravel-backend php artisan migrate:fresh --seed --force
```
- **يمسح كل بيانات القاعدة**، وبعدها يعمل حساب أدمن وحساب مفتش.
- **ما يمسحش الملفات المرفوعة:** صور ووثائق التقارير في الـ volume `laravel_storage`، فتقعد بدون أي سجل يشاور عليها. لو تبي تمسحها معاها (**نهائياً، بدون رجوع**)، شغّل بعد الأمر اللي فوق:
  ```bash
  docker compose exec laravel-backend rm -rf storage/app/report_photos storage/app/report_documents
  ```
- القيم تيجي من `.env` على السيرفر: `SEED_ADMIN_EMAIL` و`SEED_INSPECTOR_EMAIL` و`SEED_PASSWORD`، وتتمرر للـ container من `docker-compose.yml`. لو وحدة ناقصة، `docker compose` يوقف برسالة واضحة.
- بعد تغيير `.env` لازم `docker compose up -d laravel-backend` باش الـ container ياخذ القيم الجديدة.

