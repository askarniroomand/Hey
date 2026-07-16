# راهنمای نصب Hey (Production)

## پیش‌نیاز
- هاست اشتراکی Apache + PHP 8.3
- MySQL 8.x
- SSL
- cron
- اکانت One-API
- پروژه Firebase (FCM + Crashlytics)

## ۱) دیتابیس
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p hey_db < database/migrations/002_indexes.sql
mysql -u root -p hey_db < database/migrations/003_procedures.sql
mysql -u root -p hey_db < database/seeds/seed.sql
```

## ۲) Backend
1. آپلود پوشه `backend` (یا فقط محتوا)
2. DocumentRoot را به `backend/public` اشاره دهید (یا subdomain `api.`)
3. کپی `config/.env.example` → `config/.env`
4. مقادیر DB، JWT، ONE_API_TOKEN، FCM را پر کنید
5. پرمیشن:
```bash
chmod -R 775 backend/storage
```
6. تست: `https://api.domain.com/v1/health`

## ۳) Cron
```
* * * * * php /home/USER/backend/cron/runner.php >/dev/null 2>&1
```

## ۴) Admin
- مسیر: `https://domain.com/admin/`
- کاربر: `admin`
- رمز: `Admin@123456` → **فوری تغییر دهید**

## ۵) Android
1. Android Studio → Open `android/`
2. `google-services.json` را اضافه و پلاگین‌های Firebase را در gradle فعال کنید
3. `BASE_URL` را در `app/build.gradle.kts` تنظیم کنید
4. Build → Run

## ۶) چک‌لیست go-live
- [ ] APP_DEBUG=false
- [ ] HTTPS
- [ ] رمز ادمین
- [ ] JWT_SECRET تصادفی
- [ ] One-API کار می‌کند
- [ ] FCM تست شد
- [ ] بکاپ cron
