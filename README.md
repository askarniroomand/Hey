# Hey — دستیار هوشمند شخصی | برند DevDasht

[![License: MIT](https://img.shields.io/badge/License-MIT-7C4DFF.svg)](LICENSE)
[![Android](https://img.shields.io/badge/Android-Kotlin%20%2B%20Compose-00BCD4.svg)](android/)
[![PHP](https://img.shields.io/badge/Backend-PHP%208.3-777BB4.svg)](backend/)
[![Demo](https://img.shields.io/badge/Demo-Live-success.svg)](https://askarniroomand.github.io/Hey/)
[![Download APK](https://img.shields.io/badge/Download-APK%20v1.0.1-7C4DFF.svg)](releases/Hey-AI-v1.0.1-release.apk)

> اپلیکیشن یادآور هوشمند فارسی با هوش مصنوعی اختصاصی **Dashti AI / DevDasht AI**  
> Open Source · Production Ready · Android Native + PHP 8.3 + MySQL

---

## 📲 دانلود و نصب (APK)

| | |
|--|--|
| **نسخه نمونه** | [Hey-AI-v1.0.1-release.apk](https://github.com/askarniroomand/Hey/raw/main/releases/Hey-AI-v1.0.1-release.apk) |
| **GitHub Releases** | [Releases](https://github.com/askarniroomand/Hey/releases) |
| **حداقل اندروید** | 8.0 (API 26) |

1. لینک بالا را روی گوشی باز کنید و APK را دانلود کنید.
2. در تنظیمات گوشی، **نصب از منابع ناشناس** را برای مرورگر فعال کنید.
3. فایل را باز کرده و نصب کنید.

> برای ورود، AI و همگام‌سازی باید بک‌اند سرور شما در دسترس باشد. جزئیات بیشتر: [releases/README.md](releases/README.md)

---

## ✨ دموی تعاملی

**[▶ باز کردن دموی زنده](https://askarniroomand.github.io/Hey/)**

دموی مرورگری شامل:

- موبایل mockup تعاملی (خانه · چت دشتی · تقویم · آلارم)
- شبیه‌سازی NLP فارسی برای ثبت هشدار
- تقویم شمسی / میلادی / قمری
- آلارم تمام‌صفحه با فلش و Snooze

> دمو **بدون API key** کار می‌کند؛ پاسخ‌های AI به‌صورت محلی شبیه‌سازی شده‌اند تا سکرت‌ها پخش نشوند.

محلی:

```bash
# هر static server
cd demo && python3 -m http.server 8080
# سپس http://localhost:8080
```

---

## نمای کلی

| مورد | مقدار |
|------|--------|
| نام محصول | Hey |
| برند | DevDasht |
| دستیار AI | Dashti AI (DevDasht AI) |
| پلتفرم موبایل | Android Native (Kotlin + Jetpack Compose) |
| بک‌اند | PHP 8.3 · REST API · JWT · Apache (هاست اشتراکی) |
| دیتابیس | MySQL 8.x |
| هوش مصنوعی | One-API (`gpt-4.1-nano` / `gpt-4.1-mini`) — **فقط از سمت سرور** |
| پنل مدیریت | Bootstrap 5 · RTL · Ajax · Chart.js |
| Min SDK | 26 |
| Target SDK | 35 |
| زبان UI | کاملاً فارسی · راست‌چین |
| مجوز | MIT (Open Source) |

---

## ساختار پروژه

```
Hey/
├── demo/                 # دموی تعاملی (GitHub Pages)
├── docs/                 # تحلیل، معماری، ERD، API، امنیت، Roadmap
├── database/             # Schema، Migrations، Seeds
├── backend/              # API ماژولار PHP 8.3
├── admin/                # پنل مدیریت
├── android/              # اپلیکیشن Android
├── hosting/              # بسته آماده آپلود هاست
├── SECURITY.md           # سیاست سکرت‌ها و گزارش باگ
├── LICENSE               # MIT
└── README.md
```

---

## امنیت و سکرت‌ها

**هیچ API token، رمز دیتابیس، JWT secret یا keystore در گیت commit نمی‌شود.**

| فایل | وضعیت |
|------|--------|
| `backend/config/.env` | gitignore — از `.env.example` کپی کنید |
| `android/local.properties` | gitignore |
| `android/keystore.properties` + `*.jks` | gitignore |
| `android/app/google-services.json` | gitignore — از `.example` استفاده کنید |
| `*.apk` / `*.zip` / لاگ‌ها / آپلودها | gitignore |

جزئیات: [SECURITY.md](SECURITY.md)

```bash
cp backend/config/.env.example backend/config/.env
# مقادیر واقعی را فقط روی سرور/ماشین خودتان بگذارید
```

---

## شروع سریع

### ۱. دیتابیس
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p hey_db < database/seeds/seed.sql
```

### ۲. بک‌اند
```bash
cp backend/config/.env.example backend/config/.env
# DB، JWT_SECRET، ONE_API_TOKEN، FCM را تنظیم کنید
# DocumentRoot را روی backend/public تنظیم کنید
```

### تست Backend
```bash
php backend/tests/run.php
```

### ۳. پنل مدیریت
مرورگر: `https://your-domain.com/admin/`  
پیش‌فرض: `admin` / `Admin@123456` (**حتماً بعد از نصب تغییر دهید**)

### ۴. اندروید
```bash
cd android
# google-services.json را از Firebase اضافه کنید (docs/10-firebase-setup.md)
# BASE_URL را در app/build.gradle.kts تنظیم کنید
./gradlew test
./gradlew assembleDebug
```

راهنمای هاست: [HOSTING-GUIDE-FA.md](HOSTING-GUIDE-FA.md) · [INSTALL.md](INSTALL.md)

---

## ویژگی‌های کلیدی

- ثبت هشدار با زبان طبیعی فارسی (Dashti AI)
- **تقویم کامل** شمسی / میلادی / قمری — نمای ماه / هفته / روز
- انتخابگر تاریخ‌زمان شمسی برای ثبت هشدار
- هشدار تمام‌صفحه + ویبره + **چشمک فلش** + TTS + Snooze چندمرحله‌ای
- **Re-alert زنجیره‌ای** اگر کاربر پاسخ ندهد (تا ۳ بار + FCM سرور)
- شخصیت‌های متنوع AI (طنز، رسمی، مادربزرگ، …)
- ویجت امروز (همگام با Room)
- پنل مدیریت کامل + AI Control Center
- Swagger UI: `/swagger.html`
- تبلیغات بنری / تمام‌صفحه / Native / Reward
- FCM · JWT · Rate Limit · Crashlytics

---

## مستندات

| فایل | محتوا |
|------|--------|
| [docs/01-analysis.md](docs/01-analysis.md) | تحلیل پروژه و نیازمندی‌ها |
| [docs/02-architecture.md](docs/02-architecture.md) | معماری سیستم |
| [docs/03-folder-structure.md](docs/03-folder-structure.md) | ساختار پوشه‌ها |
| [docs/04-erd.md](docs/04-erd.md) | ERD و روابط |
| [docs/05-api.md](docs/05-api.md) | مشخصات API |
| [docs/06-ai.md](docs/06-ai.md) | معماری هوش مصنوعی |
| [docs/07-security.md](docs/07-security.md) | امنیت |
| [docs/08-roadmap.md](docs/08-roadmap.md) | Roadmap و Sprint |
| [docs/openapi.yaml](docs/openapi.yaml) | OpenAPI / Swagger |
| [SECURITY.md](SECURITY.md) | سکرت‌ها و گزارش آسیب‌پذیری |

---

## مجوز

[MIT License](LICENSE) © 2026 DevDasht / askarniroomand

آزاد برای استفاده، تغییر و انتشار — بدون پخش کردن سکرت‌ها و توکن‌های واقعی.
