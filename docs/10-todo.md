# 10. الحاجات الباقية

- [x] جدول `users`: `name` و`role` و`password` ولّوا مطلوبين.
- [x] دمج `supervisors` و`inspectors` في `employees` مع علاقة ذاتية (`supervisor_no`).
- [x] حذف `schema_tables.php` الفاضي.
- [x] توحيد أسماء الأعمدة بحروف صغيرة (`employee_no`) في الملفات.
- [ ] الداتا بيس فيها العمود القديم `employee_No`: لازم `migrate:fresh` (يمسح البيانات) أو migration فيها `renameColumn`.
- [ ] التحقق أن `visits.employee_no` مفتش و`supervisor_no` مشرف: في الكود (validation)، أو composite FK (شوف [07-foreign-keys-postgis.md](07-foreign-keys-postgis.md)).
- [x] إرجاع migration جدول `personal_access_tokens` (Sanctum) قبل ما تبدا في تسجيل الدخول.
- [x] الـ Models: `$primaryKey` والعلاقات (انكتبوا، شوف [04-models.md](04-models.md) و[08-relations.md](08-relations.md)). والـ timestamps انضافت في الـ migrations.
- [ ] `$fillable` في الـ Models (مع الـ controllers والـ Form Requests).
- [x] تشغيل `php artisan migrate:refresh` على داتا بيس التطوير عشان الـ timestamps تتطبق (اتنفذ 2026-12-02).
- [x] أول أدمن: `AdminSeeder` (شوف [26-seeders.md](26-seeders.md)). يحتاج `SEED_ADMIN_EMAIL` و`SEED_PASSWORD` في `.env` وبعدين `php artisan db:seed`.
- [x] الـ controllers (فاضيين، 5 دوال): `Employee` و`Region` و`Business` و`TaxDeclaration` و`Visit` و`Report` و`ReportPhoto` و`ReportDocument` و`ViolationType`. اتولدوا بـ `make:controller XController --api --model=X`.
- [ ] كتابة دوال الـ controllers (`index` و`store` و`show` و`update` و`destroy`) مع الـ Form Requests والـ routes.
- [x] `GET /me` للتطبيقين.
- [ ] باقي الـ auth: تغيير كلمة السر، فرض `must_change_password` (شوف [20-auth-status.md](20-auth-status.md)).
- [ ] تفعيل `extension=intl` في `C:\php\php.ini`.
- [ ] (اختياري) indexes لأعمدة الـ FK، وGIST index للـ location.
