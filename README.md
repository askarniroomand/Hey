<div align="center">

<img src="assets/brand/logo-readme.png" width="140" alt="Hey AI Logo"/>

# Hey AI
### دستیار هوشمند شخصی فارسی · برند **DevDasht**

**DevDasht AI** · یادآور NLP · تقویم سه‌گانه · آلارم غیرقابل‌نادیده

<br/>

[![Live Demo](https://img.shields.io/badge/🎮_Live_Demo-askarniroomand.github.io-7C4DFF?style=for-the-badge&labelColor=0A0E28)](https://askarniroomand.github.io/Hey/)
[![Download APK](https://img.shields.io/badge/📲_Download_APK-v1.0.1-00BCD4?style=for-the-badge&labelColor=0A0E28)](https://github.com/askarniroomand/Hey/releases/download/v1.0.1/Hey-AI-v1.0.1-release.apk)
[![GitHub Release](https://img.shields.io/badge/⭐_Star_on_GitHub-Hey-FFC107?style=for-the-badge&labelColor=0A0E28)](https://github.com/askarniroomand/Hey)

<br/>

[![License: MIT](https://img.shields.io/badge/License-MIT-7C4DFF?style=flat-square&logo=opensourceinitiative&logoColor=white)](LICENSE)
[![Android](https://img.shields.io/badge/Android-Kotlin_%2B_Compose-3DDC84?style=flat-square&logo=android&logoColor=white)](android/)
[![PHP](https://img.shields.io/badge/Backend-PHP_8.3-777BB4?style=flat-square&logo=php&logoColor=white)](backend/)
[![MySQL](https://img.shields.io/badge/Database-MySQL_8-4479A1?style=flat-square&logo=mysql&logoColor=white)](database/)
[![AI](https://img.shields.io/badge/AI-DevDasht_AI-00BCD4?style=flat-square&logo=openai&logoColor=white)](docs/06-ai.md)
[![RTL](https://img.shields.io/badge/UI-Persian_RTL-E91E63?style=flat-square)](#-ویژگی‌ها)
[![Release](https://img.shields.io/github/v/release/askarniroomand/Hey?style=flat-square&color=7C4DFF)](https://github.com/askarniroomand/Hey/releases)
[![Stars](https://img.shields.io/github/stars/askarniroomand/Hey?style=flat-square&color=FFC107)](https://github.com/askarniroomand/Hey/stargazers)

<br/>

<img src="assets/brand/social-banner.jpg" alt="Hey AI — Persian Smart Assistant by DevDasht" width="100%"/>

<p>
  <b>Open Source</b> · Production Ready · Android Native + PHP 8.3 + MySQL<br/>
  هیچ API token یا سکرتی در ریپو نیست — فقط کد و نمونه‌ی نصب.
</p>

</div>

---

## 🚀 شروع در ۳۰ ثانیه

<table>
<tr>
<td width="33%" align="center">

### ① دمو
بدون نصب، همین الان امتحان کن

[**▶ Live Demo**](https://askarniroomand.github.io/Hey/)

</td>
<td width="33%" align="center">

### ② APK
دانلود و نصب روی گوشی

[**📲 v1.0.1 Release**](https://github.com/askarniroomand/Hey/releases/tag/v1.0.1)

</td>
<td width="33%" align="center">

### ③ سورس
کلون کن و بساز

[**💻 Repository**](https://github.com/askarniroomand/Hey)

</td>
</tr>
</table>

```bash
git clone https://github.com/askarniroomand/Hey.git
cd Hey
# دمو محلی:
cd demo && python3 -m http.server 8080
```

---

## ✨ ویژگی‌ها

<table>
<tr>
<td width="50%">

### 🧠 DevDasht AI
ثبت هشدار با **زبان طبیعی فارسی**  
«فردا ساعت ۵ برو دکتر» → هشدار آماده

</td>
<td width="50%">

### 📅 تقویم سه‌گانه
**شمسی · میلادی · قمری**  
نمای ماه / هفته / روز + DatePicker فارسی

</td>
</tr>
<tr>
<td width="50%">

### 🚨 آلارم چندلایه
تمام‌صفحه · ویبره · **فلش** · TTS  
Snooze + Re-alert زنجیره‌ای تا ۳ بار + FCM

</td>
<td width="50%">

### 🎭 ۸ شخصیت AI
طنز · رسمی · دوستانه · گیمر  
استاد · ربات · مادربزرگ · رئیس

</td>
</tr>
<tr>
<td width="50%">

### 🎛️ پنل مدیریت
کاربران · تبلیغات · اعلان · AI Center  
لاگ · بکاپ · نقش و دسترسی · Swagger

</td>
<td width="50%">

### 🔐 امنیت Production
JWT · Rate Limit · Secret فقط سرور  
توکن AI **هرگز** داخل اپ نیست

</td>
</tr>
</table>

<details>
<summary><b>📋 لیست کامل قابلیت‌ها</b></summary>

<br/>

- ثبت / ویرایش / حذف هشدار با اولویت، رنگ، دسته، لوکیشن، فایل
- یادآوری‌های چندزمانه (۵/۱۰/۳۰ دقیقه، ساعت، روز، هفته، دلخواه)
- ویجت «امروز» همگام با Room
- Onboarding: نام، سن، جنسیت، تم، صدا، شخصیت
- احراز هویت JWT (Access + Refresh)
- تبلیغات Banner / Interstitial / Native / Reward
- Crashlytics · FCM · Admin broadcast
- بسته آماده هاست اشتراکی (`hosting/`)

</details>

---

## 🏗 معماری

```mermaid
flowchart LR
  subgraph Client["📱 Android"]
    UI[Compose UI]
    Room[(Room)]
    FCM[FCM]
  end

  subgraph Server["☁️ PHP 8.3 API"]
    API[REST + JWT]
    AI[OneApiService]
    ADM[Admin Panel]
  end

  subgraph Data["🗄️ MySQL 8"]
    DB[(hey_db)]
  end

  UI --> API
  Room -. sync .-> API
  FCM --> UI
  API --> DB
  API --> AI
  ADM --> API
```

| لایه | تکنولوژی |
|:-----|:---------|
| **Mobile** | Kotlin · Jetpack Compose · Hilt · Room · WorkManager · FCM |
| **API** | PHP 8.3 · Modular Controllers · JWT · Rate Limit · Cron |
| **DB** | MySQL 8 · Migrations · Seeds · Procedures |
| **AI** | One-API (`gpt-4.1-nano` / `mini`) — **server-side only** |
| **Admin** | Bootstrap 5 · RTL · Ajax · Chart.js |
| **Min / Target SDK** | 26 / **35** |

---

## 📂 ساختار پروژه

```text
Hey/
├── 🎮 demo/          دموی تعاملی (GitHub Pages)
├── 📱 android/       اپ Kotlin + Compose
├── ⚙️  backend/       REST API PHP 8.3
├── 🛠️  admin/         پنل مدیریت
├── 🗄️  database/      Schema · Migrations · Seeds
├── ☁️  hosting/       بسته آپلود هاست
├── 📦 releases/      APK نمونه نصب
├── 📚 docs/          معماری · API · امنیت · Roadmap
├── 🎨 assets/brand/  لوگو و بنر
└── 🔒 SECURITY.md    سیاست سکرت‌ها
```

---

## 📲 دانلود APK

<div align="center">

| فایل | نسخه | لینک |
|:-----|:----:|:----:|
| `Hey-AI-v1.0.1-release.apk` | **1.0.1** | [⬇️ دانلود مستقیم](https://github.com/askarniroomand/Hey/releases/download/v1.0.1/Hey-AI-v1.0.1-release.apk) |
| همه نسخه‌ها | — | [Releases](https://github.com/askarniroomand/Hey/releases) |

**حداقل اندروید:** 8.0 (API 26)

</div>

1. APK را روی گوشی دانلود کنید  
2. **Install unknown apps** را برای مرورگر فعال کنید  
3. نصب و اجرا  

> برای ورود / AI / همگام‌سازی، بک‌اند باید روی سرور شما بالا باشد.  
> راهنما: [releases/README.md](releases/README.md)

---

## ⚡ نصب سریع (توسعه‌دهنده)

### ۱) دیتابیس
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p hey_db < database/seeds/seed.sql
```

### ۲) بک‌اند
```bash
cp backend/config/.env.example backend/config/.env
# DB · JWT_SECRET · ONE_API_TOKEN · FCM را پر کنید
# DocumentRoot → backend/public
php backend/tests/run.php
```

### ۳) پنل
```
https://your-domain.com/admin/
# پیش‌فرض: admin / Admin@123456  ← حتماً عوض کنید
```

### ۴) اندروید
```bash
cd android
# google-services.json از Firebase (docs/10-firebase-setup.md)
# BASE_URL را تنظیم کنید
./gradlew assembleDebug
```

📖 [INSTALL.md](INSTALL.md) · [HOSTING-GUIDE-FA.md](HOSTING-GUIDE-FA.md)

---

## 🔐 امنیت

<div align="center">

**هیچ API token · رمز دیتابیس · JWT secret · keystore در گیت commit نمی‌شود.**

</div>

| فایل | وضعیت |
|:-----|:------|
| `backend/config/.env` | 🚫 gitignore — از `.env.example` |
| `android/keystore*.jks` | 🚫 gitignore |
| `google-services.json` | 🚫 gitignore — فقط `.example` |
| `releases/*.apk` | ✅ نمونه عمومی نصب |

جزئیات: **[SECURITY.md](SECURITY.md)**

---

## 📚 مستندات

| | سند |
|:--:|:----|
| 01 | [تحلیل و نیازمندی‌ها](docs/01-analysis.md) |
| 02 | [معماری سیستم](docs/02-architecture.md) |
| 03 | [ساختار پوشه‌ها](docs/03-folder-structure.md) |
| 04 | [ERD](docs/04-erd.md) |
| 05 | [API](docs/05-api.md) |
| 06 | [DevDasht AI](docs/06-ai.md) |
| 07 | [امنیت](docs/07-security.md) |
| 08 | [Roadmap](docs/08-roadmap.md) |
| — | [OpenAPI / Swagger](docs/openapi.yaml) |
| — | [مشارکت](CONTRIBUTING.md) |

---

## 🛤 Roadmap (خلاصه)

```text
✅ v1.0  — Core reminders · AI NLP · Calendar · Admin · Release APK
🔜 v1.1  — Widget polish · Offline-first improvements
🔮 v2.0  — iOS / multi-device sync · Advanced digests
```

---

## 🤝 مشارکت

PR و Issue باز است — خوشحال می‌شیم کمک کنی.

1. Fork → Branch → Commit (**بدون سکرت**) → PR  
2. قالب‌ها: [Bug](.github/ISSUE_TEMPLATE/bug_report.md) · [Feature](.github/ISSUE_TEMPLATE/feature_request.md)  
3. راهنما: [CONTRIBUTING.md](CONTRIBUTING.md)

---

## 📄 مجوز

<div align="center">

**[MIT License](LICENSE)** © 2026 **DevDasht** / [askarniroomand](https://github.com/askarniroomand)

آزاد برای استفاده، فورک و توسعه — فقط سکرت‌های واقعی را پخش نکنید.

<br/>

[![Star History](https://img.shields.io/github/stars/askarniroomand/Hey?style=social)](https://github.com/askarniroomand/Hey/stargazers)
&nbsp;
[![Forks](https://img.shields.io/github/forks/askarniroomand/Hey?style=social)](https://github.com/askarniroomand/Hey/network/members)

**ساخته‌شده با 💜 برای کاربران فارسی‌زبان**

<br/>

<sub>
  <a href="https://askarniroomand.github.io/Hey/">Demo</a> ·
  <a href="https://github.com/askarniroomand/Hey/releases">Releases</a> ·
  <a href="docs/">Docs</a> ·
  <a href="SECURITY.md">Security</a>
</sub>

</div>
