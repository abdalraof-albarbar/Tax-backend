# الـ unique index

المثال من جدول `visits`: زيارة مفتوحة وحدة لكل محل. الأمثلة كلها تجربت على PostgreSQL 18.

## 1. `index` = فهرس

زي الفهرس في آخر الكتاب: قائمة **مرتبة** لعمود معين، وكل قيمة معاها مكان سطرها.

```
index على email              جدول users
ahmed@x.com → سطر 3          1 | sara@x.com
omar@x.com  → سطر 2          2 | omar@x.com
sara@x.com  → سطر 1          3 | ahmed@x.com
```

فايدته السرعة. جربنا ندوروا على إيميل واحد في جدول فيه 200,000 سطر، وشفنا الخطة بـ `EXPLAIN ANALYZE`:

| | الخطة | شن قرت الداتا بيس |
|---|---|---|
| بدون index | `Seq Scan` | الجدول كله، ورمت 199,999 سطر |
| بيه | `Index Scan` | مشت للسطر طول |

## 2. `unique` = بدون تكرار

قاعدة على الفهرس: كل قيمة تنكتب فيه **مرة وحدة بس**. لو القيمة موجودة، السطر الجديد يترفض:

```
ERROR:  duplicate key value violates unique constraint "users_email_unique"
```

| | يسرع البحث | يمنع التكرار | مثال في المشروع |
|---|---|---|---|
| `->index()` | إيه | لا | `visits.employee_no`: المفتش عنده زيارات هلبة |
| `->unique()` | إيه | إيه | `users.email` و`reports.qr_code` |

`NULL` ما ينحسبش تكرار: عمود `unique` يقبل أكثر من سطر فاضي.

## 3. ليش ما خليناش `tax_number` نفسه `unique`؟

`$table->string('tax_number')->unique()` تمنع التكرار في **الجدول كله**. يعني المحل ياخذ زيارة وحدة في عمره، حتى بعد ما تكمل.

احني نبوا نمنعوا التكرار بين الزيارات **المفتوحة** بس، فنزيدوا `WHERE`. هذا اسمه **partial unique index**:

```sql
CREATE UNIQUE INDEX visits_one_open_per_business
ON visits (tax_number)
WHERE deleted_at IS NULL AND status NOT IN ('submitted', 'cancelled')
```

`WHERE` تحدد من يدخل الفهرس، و`UNIQUE` تمنع التكرار داخله:

| visit_id | tax_number | status | deleted_at | في الفهرس؟ |
|---|---|---|---|---|
| 1 | T1 | `submitted` | فاضي | لا، كملت |
| 2 | T1 | `cancelled` | فاضي | لا، ملغية |
| 3 | T1 | `assigned` | 2026-12-22 | لا، ممسوحة |
| 4 | T1 | `scheduled` | فاضي | **إيه** |
| 5 | T1 | `assigned` | فاضي | **تترفض**، زيارة 4 مازالت مفتوحة |

- زيارة 4 كملت أو تلغت أو انمسحت؟ تطلع من الفهرس بروحها، وزيارة 5 تنقبل.
- القاعدة تخدم حتى في التعديل: لو زيارة 5 مفتوحة، ما تقدرش ترجع زيارة 4 لـ `started`.

## 4. الفرق بين `->unique()` و`CREATE UNIQUE INDEX`

من داخل نفس الشي: `->unique()` تخلي PostgreSQL يصنع unique index بروحه. الفرق في الشرط:

| | يصنع unique index؟ | يقبل `WHERE`؟ |
|---|---|---|
| `->unique()` | إيه | لا |
| `CREATE UNIQUE INDEX` | إيه | إيه |

لهذا كتبناه بـ `DB::statement` في `create_visits_table.php`.

**متى تستعمل كل وحدة؟**
- القيمة ما تتكررش أبداً: `->unique()`.
- التكرار ممنوع في حالة معينة بس: unique index ومعاه `WHERE`.

## 5. طلبين في نفس اللحظة

فحص `validate` بروحه ما يكفيش: الطلبين يفحصوا قبل ما أي واحد فيهم يخزن، والاثنين يلقوا المحل فاضي. الـ index يحلها:

1. الأول يكتب `T1` في الفهرس.
2. الثاني **يستنى** لين الأول يكمل.
3. يلقى `T1` موجود ويترفض. (لو الأول فشل وتراجع، الثاني ينقبل.)

`saveVisit()` في `VisitController` تمسك الرفض هذا وترجعه `422` برسالة `This business already has an open visit`. الشرح خطوة بخطوة في [34-visit-store-code.html](34-visit-store-code.html).
