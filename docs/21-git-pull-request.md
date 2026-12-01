# 21. برانش و Pull Request ودمج في main

الـ **Pull Request (PR)** طلب في GitHub: "هاذي التغييرات اللي في البرانش، راجعها وادمجها في `main`".

```
main      A ───────────────────────── M      (after merge)
           \                         /
branch      B (your commit) ────────┘
                 push → PR → review → merge
```

## 1. الخطوات

ابدا من `main` محدّث:
```powershell
git switch main
```
```powershell
git pull
```
اعمل برانش جديد (الاسم: `v<رقم>-<وصف-قصير>`):
```powershell
git switch -c v15-change-password
```
اكتب الكود، وبعدها شوف شن تغيّر:
```powershell
git status
```
```powershell
git diff
```
اختار الملفات واعمل commit:
```powershell
git add app routes docs
```
```powershell
git commit -m "Add change password endpoint"
```
ارفع البرانش:
```powershell
git push -u origin v15-change-password
```
افتح الـ PR:
```powershell
gh pr create --base main --title "Add change password endpoint" --body "What changed and how I tested it"
```
راجعه:
```powershell
gh pr diff
```
```powershell
gh pr view --web
```
ادمجه:
```powershell
gh pr merge --merge
```
رجّع جهازك على `main` الجديد:
```powershell
git switch main
```
```powershell
git pull
```

## 2. معنى الأوامر

| الأمر | معناه |
|---|---|
| `git switch -c <name>` | اعمل برانش وانتقل له |
| `git diff` | التغييرات اللي لسه ما اندارلهاش `add` |
| `git add` | جهّز الملفات للـ commit |
| `git commit -m` | احفظ نسخة برسالة |
| `git push -u origin <name>` | ارفع البرانش، و `-u` يربطه باللي في GitHub |
| `gh pr create --base main` | PR من برانشك الحالي لـ `main` |
| `gh pr merge --merge` | ادمج بـ merge commit |
| `git pull` | نزّل الجديد من GitHub |

## 3. أنواع الدمج

| النوع | الأمر | النتيجة |
|---|---|---|
| Merge commit | `--merge` | كل commits تقعد، ومعاها commit دمج |
| Squash | `--squash` | commits البرانش كلها تولّي واحد |
| Rebase | `--rebase` | commits تتنقل فوق `main` بدون commit دمج |

من الموقع: افتح الـ PR ← **Files changed** تشوف الـ diff ← **Merge pull request** ← **Confirm merge**.

## 4. ملاحظات
- ما تمسحش البرانش بعد الدمج: برانشات `v*` نسخ محفوظة.
- قبل `git add` تأكد ما فيش `.env` (الريبو Public).
- لو تبي تعدّل بعد فتح الـ PR: commit جديد و `git push` على نفس البرانش، والـ PR يتحدث من روحه.
