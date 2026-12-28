# مذكرات المشروع (Tax-backend)

هذا المجلد فيه شرح كل حاجة درناها واتكلمنا عليها في المشروع، مرتبة بالترتيب.
الكود تكتبه انت، والملفات هذي مرجع ترجعله.

| # | الملف | الموضوع |
|---|---|---|
| 1 | [01-project-setup.md](01-project-setup.md) | PHP 8.5، الـ PATH، composer، Docker |
| 2 | [02-project-structure.md](02-project-structure.md) | هيكلية مشروع Laravel |
| 3 | [03-routes.md](03-routes.md) | مرجع الـ API: كل الروابط، مين يستعملها، الطلب والرد والأخطاء |
| 4 | [04-models.md](04-models.md) | الـ Models: fillable وhidden وcasts والتوكنز |
| 5 | [05-migrations.md](05-migrations.md) | الـ migrations: الإنشاء والتعديل والأوامر |
| 6 | [06-database-schema.md](06-database-schema.md) | الجداول حسب الـ ERD |
| 7 | [07-foreign-keys-postgis.md](07-foreign-keys-postgis.md) | foreignId وgeography (PostGIS) |
| 8 | [08-relations.md](08-relations.md) | العلاقات بين الـ Models |
| 9 | [09-raw-sql.md](09-raw-sql.md) | كتابة SQL بإيدك داخل Laravel |
| 10 | [10-todo.md](10-todo.md) | الحاجات الباقية |
| 11 | [11-n-plus-one.md](11-n-plus-one.md) | مشكلة N+1 وحلها بـ `with()` |
| 12 | [12-auth-tokens.pdf](12-auth-tokens.pdf) | توكنات Sanctum: إنشاء الجدول، `morphs`، `abilities`، والـ flow بالرسم (المصدر: [12-auth-tokens.html](12-auth-tokens.html)) |
| 13 | [13-tokens-flow.html](13-tokens-flow.html) | رحلة التوكن بالأنيميشن: 4 سيناريوهات (login، طلب، توكن غلط، logout) والجداول تتغيّر، ومعنى كل عمود |
| 14 | [14-middleware.html](14-middleware.html) | الـ middleware خطوة بخطوة: شرح متحرك لكل سطر، كيف تربطه، رحلة الطلب، ومحاكي لفصل التطبيقين |
| 15 | [15-closure.html](15-closure.html) | الـ Closure بالرسم والأنيميشن: سطر سطر، تتبّع التنفيذ، `use`، `fn`، و`$next` |
| 16 | [16-role-kernel.html](16-role-kernel.html) | من `role` لين `handle`: ماكينة تفاعلية تبيّن `Kernel.php` ومين يعبّي المعاملات |
| 17 | [17-supervisor-policy.html](17-supervisor-policy.html) | المشرف يشوف مفتشينه بس: محاكي، `UserPolicy`، والـ diff (مقترح، مش مطبّق) |
| 18 | [18-users-status.html](18-users-status.html) | شن اتنفذ وشن لا، الـ pagination بالرسم، «مفتشيني»، وإيقاف الأدمن لروحه |
| 19 | [19-problems-explained.html](19-problems-explained.html) | المشاكل 012 و014 و015 بالتفصيل: أرقام الردود، الرسم، كيف تشوفها وكيف تتصلح |
| 20 | [20-auth-status.md](20-auth-status.md) | ليش `APP_KEY`، شن يخدم في الـ auth توا، وشن ناقص |
| 21 | [21-git-pull-request.md](21-git-pull-request.md) | برانش و Pull Request ودمج في `main`: الأوامر ومعناها |
| 22 | [22-change-password.html](22-change-password.html) | تغيير كلمة السر وفرض `must_change_password`: شرح متحرك وخطوة بخطوة (مطبّق 2026-12-28، والأدمن مستثنى من الفرض) |
| 23 | [23-model-relations.html](23-model-relations.html) | رسمة تفاعلية للجداول وعلاقاتها، والكود اللي يتحط في كل Model (`$primaryKey` والعلاقات) |
| 24 | [24-subordinates-relation.html](24-subordinates-relation.html) | علاقة `subordinates()` الذاتية: تفكيك الكود وتجربة على بيانات وليش لازم نكتب أسماء المفاتيح |
| 25 | [25-belongs-to-many.html](25-belongs-to-many.html) | علاقة `belongsToMany` (Report وViolationType): الوسائط الستة، SQL الناتج، وتجربة `attach` و`detach` و`sync` |
| 26 | [26-seeders.md](26-seeders.md) | الـ seeder متاع الأدمن: `config/seed.php` و`.env` و`AdminSeeder` خطوة بخطوة |
| 27 | [27-crud-controllers.html](27-crud-controllers.html) | الدوال الخمس في الـ controllers: مسار الطلب، الأغلاط (أسماء الحقول و`$fillable`)، وليش المفتش ما يوصلش لروابط React |
| 28 | [28-report-location-point.html](28-report-location-point.html) | تحويل `latitude` و`longitude` لنقطة `geography` (`ST_MakePoint` و`ST_SetSRID` و`DB::raw`): شرح تفاعلي للأسطر. (الموقع انتقل لـ `visits.start_location` في 2026-12-23) |
| 29 | [29-inspector-visits-code.html](29-inspector-visits-code.html) | زيارات المفتش: كيف يشوف شغله هو بس، شرح تفاعلي سطر بسطر |
| 30 | [30-deploy-github-actions.md](30-deploy-github-actions.md) | النشر التلقائي على السيرفر لما يصير push على `main`: شنو يعمل، وليش `--build`، والـ secrets |
| 31 | [31-pr19-visit-code-explained.pdf](31-pr19-visit-code-explained.pdf) | شرح كود PR 19 (دوال `Visit` وإجراءات المفتش) بالتفصيل، وليش الملفات متقسمة هكي (الـ trait و`Concerns` وفصل الـ controllers). المصدر: [html](31-pr19-visit-code-explained.html) |
| 32 | [workflows/README.md](workflows/README.md) | مخططات سير العمل لـ PR 19: كيف كل طلب يمشي في الخدمة بعد التعديلات (Mermaid)، مع الـ 401 و403 و404 و409 و422 |
| 33 | [parameters/README.md](parameters/README.md) | شرح الـ parameters والقيم الممكنة لدوال الملفات: الأقراص في `config/filesystems.php`، و`response()` (`inline` و`attachment`)، و`nosniff`، والكاش و`Cache-Control` بكل قيمه |
| 34 | [34-visit-store-code.html](34-visit-store-code.html) | كود إضافة الزيارة (`VisitController::store`) خطوة بخطوة: شن فيه `$request`، وقيمة كل متغير، والـ SQL، وشن تدير كل دالة من داخل |
| 38 | [38-unique-index.md](38-unique-index.md) | الـ unique index: شن معنى `index` و`unique`، وليش زدنا `WHERE` بدل ما نخلوا العمود نفسه `unique` |
| 39 | [39-hidden-start-location.html](39-hidden-start-location.html) | ليش `start_location` في `$hidden`: محاكاة الطلب خطوة بخطوة، وشن معنى رموز PostGIS |
| 40 | [40-save-visit-explained.html](40-save-visit-explained.html) | دالة `saveVisit` سطر بسطر بالأنيميشن، وشن معنى `self::` |
| 41 | [41-pr40-explained.html](41-pr40-explained.html) | شرح PR 40 بالأنيميشن: إلغاء الزيارة، والمسح للأدمن بس، و`notes`، وشن باقي للخطوة 3 |
| 42 | [42-pr48-explained.html](42-pr48-explained.html) | شرح PR 48 بالأنيميشن: المشرف يعين مفتش للزيارة (`assign`) |
| 43 | [43-pr49-explained.html](43-pr49-explained.html) | شرح PR 49 بالأنيميشن: `start` بالموقع، والتقرير في `started` بس، وقفل الصف وقت الحفظ |
| - | [visit-status-workflow.html](visit-status-workflow.html) | حالات الزيارة: من يغير كل حالة، والفحوصات، وشن مسموح في كل حالة، وخطوات الكود |
| - | [database-erd.html](database-erd.html) | ERD الجداول قبل وبعد حالات الزيارة |
| - | [storageSaving.md](storageSaving.md) | رفع الملفات وحفظها بـ `store()` وحفظ مسارها في الداتا بيس |
| - | [auth.html](auth.html) | صفحة شرح الـ auth كاملة (Flutter وReact) |

ورسمة الـ ERD موجودة في [tax-erd.pdf](tax-erd.pdf).
المشاكل اللي نلقوها في الكود تنحفظ في مجلد [../problems](../problems/README.md).
