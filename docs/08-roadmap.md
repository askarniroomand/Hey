# بخش ۸ — Roadmap و Sprint Planning

## Roadmap محصول

### Q1 — MVP Production (فعلی)
- Auth کامل + Onboarding
- CRUD هشدار + آلارم تمام‌صفحه + TTS
- DevDasht AI chat + parse reminder
- داشبورد کاربر
- پنل ادمین کامل
- FCM پایه
- ویجت ساده
- تبلیغات پایه

### Q2 — رشد
- OTP پیامکی
- تقویم شمسی کامل با PersianDate UI grid
- Snooze سفارشی و re-alert زنجیره‌ای
- Reward ads + mediation
- گزارش‌های پیشرفته ادمین
- A/B شخصیت AI

### Q3 — مقیاس
- FCM HTTP v1
- چند دستگاه پیشرفته
- اشتراک Premium (اختیاری)
- Export/Import
- Wear OS lite

### Q4 — هوشمندتر
- پیش‌بینی فراموشی شخصی‌سازی‌شده
- برنامه هفتگی خودکار
- Voice input on-device

---

## Sprint Planning (۸ اسپرینت × ۲ هفته)

| Sprint | تمرکز | Deliverable |
|--------|--------|-------------|
| S1 | اسکلت | DB schema, PHP core, routing, admin login |
| S2 | Auth + User | register/login/JWT, onboarding API+UI |
| S3 | Reminders | CRUD, Room sync, AlarmManager |
| S4 | Full-screen alarm | TTS, vibrate, snooze, done, boot reschedule |
| S5 | DevDasht AI | chat, parse, digest, personas |
| S6 | Admin panel | dashboard, users, ads, notif, AI center |
| S7 | Polish | calendar, widget, ads client, charts |
| S8 | Hardening | security audit, crashlytics, store listing, load test |

---

## Definition of Done
- Endpoint در OpenAPI
- اعتبارسنجی فارسی
- لاگ activity برای عملیات حساس
- تست دستی مسیر اصلی (happy path)
- بدون secret در کلاینت

## تیم پیشنهادی
- 1 Android Senior
- 1 PHP Backend
- 1 UI/UX
- 0.5 DevOps / Shared hosting specialist
- 0.5 PM
- 0.5 AI Engineer (prompt + evaluation)
