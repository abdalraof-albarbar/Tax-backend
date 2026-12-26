# 4. صور ووثائق التقارير في React (`/api/react/report-photos` و`/report-documents`)

الملفات: `app/Http/Controllers/ReportPhotoController.php` و`app/Http/Controllers/ReportDocumentController.php`
الـ routes: `apiResource('report-photos', ...)` و`apiResource('report-documents', ...)` في `routes/react.php` (ما تغيروش).

الاتنين نفس الكود بالضبط، الفرق: الصورة `jpg,jpeg,png` في `report_photos`، والوثيقة `pdf,jpg,jpeg,png` في `report_documents`. الرسمة تحت للصور، والوثائق نفسها.

**قبل PR 19:** أي مشرف يشوف ويعدل ويمسح صور ووثائق أي تقرير، لأن `show(ReportPhoto $reportPhoto)` يلقاها بالرقم بس.
**بعد PR 19:** كل دالة تمر على `ReportPhoto::visibleTo` (أو `ReportDocument::visibleTo`)، والإضافة والتعديل يتأكدوا إن التقرير الجديد تبعه.

## العرض والحذف والقائمة

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as ReportPhotoController
    participant S as ReportPhoto::visibleTo
    participant Disk as Storage local
    participant DB as PostgreSQL
    App->>Ctl: GET /report-photos/7 or DELETE /report-photos/7
    Ctl->>S: visibleTo(user)->findOrFail(7)
    S->>DB: photo_id = 7 AND report_id IN (visible reports)
    alt not visible
        DB-->>App: 404
    else show
        Ctl-->>App: 200 photo
    else destroy
        Ctl->>Disk: delete(photo_url)
        Ctl->>DB: delete row
        Ctl-->>App: 204
    end
```

- `index` نفس الشي بدون `findOrFail`: `visibleTo(user)->orderBy('photo_id')->paginate(20)`.
- في الوثائق، `show` يرجّع الوثيقة مع `report` متاعها (`load('report')`).

## الإضافة: `POST /api/react/report-photos`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as ReportPhotoController@store
    participant Val as Validator
    participant R as Report::visibleTo
    participant Disk as Storage local
    participant DB as PostgreSQL
    App->>Ctl: POST multipart report_id + photo
    Ctl->>Val: report_id exists, photo jpg/jpeg/png max 5MB
    alt invalid
        Val-->>App: 422
    end
    Ctl->>R: visibleTo(user)->whereKey(report_id)->exists()
    alt not my inspector's report
        R-->>App: 404 Report not found
    else ok
        Ctl->>Disk: store in report_photos
        Disk-->>Ctl: path
        Ctl->>DB: ReportPhoto::create(report_id, photo_url = path)
        Ctl-->>App: 201 photo
    end
```

- الفحص `abort_unless(...)` جا **قبل** `store()`، يعني الملف ما ينحفظش على القرص لو التقرير مش من حقك.

## التعديل: `PUT/PATCH /api/react/report-photos/{id}`

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as ReportPhotoController@update
    participant S as ReportPhoto::visibleTo
    participant R as Report::visibleTo
    participant Disk as Storage local
    participant DB as PostgreSQL
    App->>Ctl: update photo 7 (report_id and/or photo)
    Ctl->>S: visibleTo(user)->findOrFail(7)
    alt not visible
        S-->>App: 404
    end
    Ctl->>Ctl: validate (sometimes) or 422
    opt report_id was sent
        Ctl->>R: visibleTo(user)->whereKey(report_id)->exists()
        alt moving it to a report that is not mine
            R-->>App: 404 Report not found
        end
    end
    Ctl->>DB: lock the photo row
    alt deleted at the same moment
        DB-->>App: 404 Photo not found
    end
    opt a new file was sent
        Ctl->>Disk: store the new file
    end
    Ctl->>DB: update
    opt a new file was sent
        Ctl->>Disk: delete the old file
    end
    Ctl-->>App: 200 photo
```

- الملف القديم ينمسح **آخر شي**، بعد ما الجديد يتخزن والصف ينحفظ. فلو التخزين فشل، القديم يقعد.
- فحصين: الصورة نفسها لازم تكون تبعك، **و**لو بتنقلها لتقرير ثاني لازم هذاك كمان يكون تبعك. بدون الثاني، المشرف يقدر يحط صورة في تقرير مشرف ثاني.

## فتح الملف نفسه: `GET /api/react/report-photos/{id}/file`

الملفات في القرص الخاص `local` (`storage/app`)، وما فيش رابط `/storage/...` عام ([المشكلة 021](../../problems/021-report-files-public.md)). الطريق الوحيد للملف هذا:

```mermaid
sequenceDiagram
    participant App as React
    participant Ctl as ReportPhotoController@file
    participant S as ReportPhoto::visibleTo
    participant Disk as Storage local
    App->>Ctl: GET /report-photos/7/file + Bearer token
    Ctl->>S: visibleTo(user)->findOrFail(7)
    alt not visible
        S-->>App: 404
    end
    Ctl->>Disk: exists(photo_url)?
    alt file missing
        Disk-->>App: 404 File not found
    else ok
        Disk-->>App: 200 the image (inline, no-store)
    end
```

- نفس الـ scope متاع `show`، فالمشرف ما يفتحش ملف مفتش مشرف ثاني حتى لو غيّر الرقم.
- `<img src>` ما يبعتش الـ token، فـ React يجيب الملف بـ `fetch` مع الـ header، ويحطه في `URL.createObjectURL(blob)`.
