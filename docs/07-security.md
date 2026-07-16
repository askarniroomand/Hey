# بخش ۷ — امنیت (Production 2026)

## لایه انتقال
- HTTPS اجباری در پروداکشن
- HSTS (از پنل هاست/Cloudflare)
- TLS 1.2+

## احراز هویت
- JWT HS256 (Access کوتاه‌عمر + Refresh)
- Refresh hash در DB (SHA-256) — خود توکن ذخیره نمی‌شود
- ابطال نشست با `revoked_at`
- Admin session جدا + CSRF token

## رمز عبور
- `password_hash` / `password_verify` با BCRYPT cost 12
- حداقل طول ۶ (قابل افزایش در Validator)

## تزریق و XSS
- PDO Prepared Statements در همه queryها
- `strip_tags` + length limit ورودی
- Admin: `htmlspecialchars` (تابع `e()`)
- JSON API بدون HTML render

## CSRF
- پنل ادمین: توکن session در فرم‌های POST
- API موبایل: Bearer JWT (CSRF کمتر حساس؛ SameSite cookies برای admin)

## Rate Limit
- جدول `rate_limits`
- API عمومی: 120/min/IP
- Auth: 10/min/IP
- AI: 20/min/user + سقف روزانه

## فایل
- whitelist MIME
- محدودیت حجم
- نام UUID
- خارج از web root در `storage/uploads`

## هدرها
- X-Content-Type-Options: nosniff
- X-Frame-Options: SAMEORIGIN
- Referrer-Policy
- CORS محدود (قابل تنظیم)

## اسرار
- `.env` خارج از public
- One-API token فقط سرور
- FCM key فقط سرور
- `.htaccess` بلاک فایل‌های مخفی

## اندروید
- ProGuard/R8 در release
- Network security config
- بدون hardcode secret
- DataStore برای توکن کاربر (نه AI)

## چک‌لیست استقرار
- [ ] تغییر JWT_SECRET و APP_KEY
- [ ] تغییر رمز ادمین
- [ ] SSL فعال
- [ ] APP_DEBUG=false
- [ ] پرمیشن storage 755/775
- [ ] بکاپ cron
