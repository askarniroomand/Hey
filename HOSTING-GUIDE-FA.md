# راهنمای کامل نصب Hey روی هاست + اپ اندروید

**دامنه API/پنل:** https://lms.askarniroomand.ir  
**پشتیبانی بازیابی حساب:** [@MRROBOT_DT](https://t.me/MRROBOT_DT)  
**برند:** DevDasht · محصول: Hey · دستیار: DevDasht AI

---

## فایل‌هایی که روی دسکتاپ پروژه دارید

| فایل | کاربرد |
|------|--------|
| `public_html.zip` | **همین را روی هاست آپلود/Extract کنید** |
| `Hey-hosting-full.zip` | هاست + SQL + راهنما |
| `Hey-debug.apk` | نصب روی گوشی اندروید |
| `hosting/راهنمای-نصب-هاست.md` | همین راهنما (نسخه داخل hosting) |
| `hosting/sql/` | schema و seed |

---

## بخش ۱ — آپلود هاست (دقیق)

### ۱.۱ آپلود

1. وارد **cPanel → File Manager** شوید.
2. پوشه **`public_html`** دامنه `lms.askarniroomand.ir` را باز کنید.
3. فایل **`public_html.zip`** را آپلود کنید.
4. روی ZIP راست‌کلیک → **Extract**.
5. باید این پوشه‌ها را ببینید:

```
public_html/
  api/
  admin/
  hey/
  index.php
  .htaccess
```

### ۱.۲ دیتابیس

1. cPanel → **MySQL® Databases**
2. دیتابیس + کاربر بسازید و Full Privileges بدهید.
3. **phpMyAdmin** → دیتابیس → Import:

**اول:** `hosting/sql/schema.sql`  
(اگر نام دیتابیس شما `hey_db` نیست، داخل فایل `hey_db` را با نام واقعی عوض کنید)

**دوم:** `hosting/sql/seed.sql`

**سوم (اختیاری):** `003_procedures.sql` و `002_indexes.sql`

### ۱.۳ تنظیم env

ویرایش فایل:

```
public_html/hey/config/.env
```

```env
APP_URL=https://lms.askarniroomand.ir
APP_DEBUG=false

DB_HOST=localhost
DB_NAME=.....
DB_USER=.....
DB_PASS=.....

JWT_SECRET=رشته_تصادفی_بلند
APP_KEY=رشته_تصادفی_بلند
ENCRYPTION_KEY=رشته_تصادفی_بلند

ONE_API_TOKEN=توکن_one_api
```

### ۱.۴ Permission

روی پوشه و زیرمجموعه‌ها:

```
public_html/hey/storage  → 775
```

### ۱.۵ Cron

```
* * * * * php /home/USER/public_html/hey/cron/runner.php
```

---

## بخش ۲ — آدرس‌های نهایی بعد از نصب

| سرویس | آدرس |
|--------|------|
| صفحه اصلی | https://lms.askarniroomand.ir/ |
| Health API | https://lms.askarniroomand.ir/api/v1/health |
| Swagger | https://lms.askarniroomand.ir/api/swagger.html |
| پنل مدیریت | https://lms.askarniroomand.ir/admin/ |

### ورود پنل

- کاربر: **`admin`**
- رمز: **`Admin@123456`** → فوری عوض کنید

### API Base برای اپ

```
https://lms.askarniroomand.ir/api/
```

مثال لاگین:

```http
POST https://lms.askarniroomand.ir/api/v1/auth/login
Content-Type: application/json

{"mobile":"09123456789","password":"secret"}
```

---

## بخش ۳ — پنل مدیریت

منوها:

1. داشبورد (KPI + سلامت + نمودار)
2. کاربران
3. هشدارها
4. تبلیغات (روشن/خاموش)
5. اعلان FCM
6. نسخه اپ
7. تنظیمات
8. مدیریت API / env
9. مرکز هوش مصنوعی (Hey)
10. گزارش شمسی
11. لاگ
12. بکاپ
13. فایل‌ها
14. نقش‌ها و دسترسی‌ها

---

## بخش ۴ — اپ اندروید (APK)

### فایل

```
/Users/niroomand/Desktop/Hey/Hey-debug.apk
```

داخل APK آدرس API روی هاست شماست:

```
https://lms.askarniroomand.ir/api/
```

### نصب روی گوشی

**روش A — USB (پیشنهادی):**

1. Developer options → USB debugging ON  
2. **Install via USB** ON (شیائومی/پوکو)  
3. روی گوشی Allow بزنید  
4. روی مک:

```bash
adb install -r ~/Desktop/Hey/Hey-debug.apk
```

**روش B — فایل:**

1. `Hey-debug.apk` را به گوشی بفرستید (Download)  
2. از File Manager نصب کنید  
3. اگر خواست: «نصب از منابع ناشناس» را برای Files مجاز کنید  

### جریان‌های تست اپ

1. ثبت‌نام (نام، موبایل، رمز، جنسیت، شهر)  
2. Onboarding (شخصیت Hey، تم، صدا)  
3. ثبت هشدار + تقویم شمسی  
4. چت DevDasht AI (نیاز به ONE_API_TOKEN روی سرور)  
5. «رمز را فراموش کرده‌ام» → تلگرام **@MRROBOT_DT**

---

## بخش ۵ — چک‌لیست Go-Live

- [ ] `public_html.zip` Extract شده
- [ ] DB import (schema + seed)
- [ ] `.env` پر شده
- [ ] storage قابل نوشتن
- [ ] https://lms.askarniroomand.ir/api/v1/health = success
- [ ] پنل admin باز می‌شود
- [ ] رمز admin عوض شد
- [ ] ONE_API_TOKEN ست شد
- [ ] SSL فعال
- [ ] Cron فعال
- [ ] APK نصب و تست شد

---

## بخش ۶ — پشتیبانی

برای بازیابی حساب کاربران و مشکلات فنی تیم:

**تلگرام: [@MRROBOT_DT](https://t.me/MRROBOT_DT)**
