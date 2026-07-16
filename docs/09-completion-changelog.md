# تکمیل مرحله ۲ — Changelog

## Android
- `PersianCalendar` کامل (جلالی/میلادی/قمری) بدون وابستگی خارجی
- `CalendarScreen` با گرید ماه، هفته، روز + نشانگر هشدار
- `JalaliDateTimePicker` برای ثبت هشدار
- فرم هشدار: alerts presets، رنگ، تکرار، لوکیشن
- Full-screen alarm: فلش چشمک‌زن، شمارش معکوس ۶۰ث، snooze ۵/۱۰/۱۵/۳۰/۶۰، re-alert تا ۳ بار
- `AlarmScheduler` چند offset (۵م، ۱۰م، …)
- ویجت امروز با تاریخ شمسی و همگام‌سازی از HomeViewModel
- پروفایل: تم، رنگ، شخصیت، TTS/ویبره/فلش
- Shimmer loading در داشبورد
- AI: دکمه تحلیل رفتار + خلاصه‌ها

## Backend
- Admin API: backups, roles, permissions, files, versions, password, inactive users, ai usage
- File serve endpoint `/v1/files/{id}`
- Cron `realert_hint.php` برای FCM یادآوری missed
- Swagger UI در `public/swagger.html` + `public/docs/openapi.yaml`

## Admin
- بکاپ دستی از پنل

## Scripts
- `scripts/install_db.sh`
- `scripts/set_admin_password.php`
