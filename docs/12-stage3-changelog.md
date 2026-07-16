# مرحله ۳ — Changelog

## OTP / SMS
- جدول `otp_codes` + migration 004
- `SmsService` (log / kavenegar / melipayamak / generic_http)
- `OtpService` + `OtpController`
- API: `POST /v1/auth/otp/send` و `/v1/auth/otp/verify`
- Android: `OtpScreen`, `OtpViewModel`, `OtpRepository`
- دکمه «ورود با پیامک» در Login
- پنل: `otp-logs.php`

## Tests
- `php backend/tests/run.php` — Validator, JWT, Password, PersianDate, Helpers
- Android unit: `PersianCalendarTest`, `AlarmSchedulerTest`
- `./gradlew test`

## Lottie
- `assets/hey_welcome.json`
- `HeyLottie` composable
- Login + Onboarding

## Firebase
- `FirebaseBootstrap`
- `google-services.json.example`
- `docs/10-firebase-setup.md`
- Crashlytics/FCM deps (فعال‌سازی با google-services.json)

## Admin Shamsi
- گزارش‌ها با برچسب شمسی (Chart.js)
- تقویم شمسی ماه جاری + تعداد هشدار هر روز
- جدول مصرف AI ۱۴ روز

## Docs
- `docs/11-otp-sms.md`
- `docs/10-firebase-setup.md`
