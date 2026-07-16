# بخش ۲ — معماری سیستم Hey (2026 Standards)

## ۲.۱ نمای سطح بالا (C4 Context)

```
┌─────────────┐     HTTPS/JSON      ┌──────────────────┐     HTTPS      ┌─────────────┐
│  Android    │ ◄──────────────────► │  Apache + PHP    │ ◄────────────► │  One-API    │
│  Hey App    │                      │  REST API v1     │                │  OpenAI     │
└──────┬──────┘                      └────────┬─────────┘                └─────────────┘
       │ FCM                                  │
       ▼                                      ▼
┌─────────────┐                      ┌──────────────────┐
│  Firebase   │                      │  MySQL 8         │
│  FCM/Crash  │                      │  hey_db          │
└─────────────┘                      └──────────────────┘
       ▲                                      ▲
       │                                      │
┌──────┴──────┐                      ┌────────┴─────────┐
│ Admin Panel │ ── session/JWT ────► │  same Backend    │
│ Bootstrap 5 │                      │  + Admin routes  │
└─────────────┘                      └──────────────────┘
```

---

## ۲.۲ اصول معماری

1. **API-First** — اپ و پنل هر دو از REST v1  
2. **Modular Monolith (PHP)** — ماژول‌های مستقل، بدون فریم‌ورک سنگین  
3. **Clean Architecture lite (Android)** — Presentation → Domain → Data  
4. **Secret Isolation** — کلید AI فقط روی سرور  
5. **Offline-first reminders** — Room + WorkManager؛ sync پس‌زمینه  
6. **RTL-first UI** — فارسی از روز اول  

---

## ۲.۳ لایه‌های Backend (PHP)

```
public/index.php          → Front Controller
routes/api.php            → Route map
middleware/               → Auth, RateLimit, CORS, CSRF(admin)
modules/                  → Auth, User, Reminder, AI, Ads, Notify, Admin...
services/                 → Jwt, OneApi, Fcm, Storage, Mail
core/                     → Router, Database, Request, Response, Validator, Container
config/                   → env, app, database, ai, fcm
storage/                  → logs, cache, uploads, backups
cron/                     → scheduled jobs (shared hosting cron)
```

### الگوی ماژول
هر ماژول: `Controller` + `Service` + `Repository` + `DTO/Validator`

---

## ۲.۴ لایه‌های Android

```
app/
  presentation/     # Compose screens, ViewModels, Navigation
  domain/           # UseCases, Models, Repository interfaces
  data/             # Retrofit, Room, DataStore, Mappers, Repo impl
  di/               # Hilt modules
  core/             # Theme, Utils, Alarm, TTS, Widget
  service/          # FCM, WorkManager workers
```

**MVVM + UDF:** Screen ← StateFlow ← ViewModel ← UseCase ← Repository

---

## ۲.۵ جریان داده هشدار

```
User UI / AI NLP
      │
      ▼
ReminderRepository (Android)
      │  offline write Room
      ▼
SyncWorker ──POST/PUT──► API /v1/reminders
                              │
                              ▼
                         ReminderService
                              │
                    ┌─────────┴─────────┐
                    ▼                   ▼
               MySQL              Schedule meta
                    │
         (optional) AI analysis jobs via cron
```

---

## ۲.۶ جریان DevDasht AI

```
App ──POST /v1/ai/chat or /v1/ai/parse-reminder──► PHP AIService
                                                         │
                                              inject system prompt
                                              (name, gender, persona)
                                                         │
                                              Header: one-api-token
                                              POST One-API chat/completions
                                                         │
                                              parse JSON actions
                                                         │
                              ┌──────────────────────────┤
                              ▼                          ▼
                     create reminder?              chat reply
                              │                          │
                         ReminderRepo              Response to app
```

**هیچ توکن AI در APK نیست.**

---

## ۲.۷ احراز هویت

```
Login → validate → issue Access (15m) + Refresh (30d)
Authorization: Bearer <access>
Refresh endpoint rotates tokens
Admin panel: session cookie + CSRF برای فرم‌ها؛ API admin با JWT role=admin
```

---

## ۲.۸ زمان‌بندی و کرون (هاست اشتراکی)

| Job | فاصله | کار |
|-----|-------|-----|
| `cron/push_scheduled.php` | هر دقیقه | اعلان‌های زمان‌بندی‌شده |
| `cron/ads_rotate.php` | هر ۵ دقیقه | وضعیت کمپین |
| `cron/ai_digest.php` | روزانه | خلاصه‌های آماده |
| `cron/cleanup.php` | روزانه | لاگ/توکن منقضی |
| `cron/backup.php` | روزانه | dump SQL فشرده |
| `cron/health.php` | هر ۵ دقیقه | health metrics |

Crontab نمونه:
```
* * * * * php /path/backend/cron/runner.php
```

---

## ۲.۹ ذخیره‌سازی فایل

- آپلود: `storage/uploads/{users,reminders,ads}/YYYY/MM/`  
- اعتبارسنجی MIME + اندازه  
- نام فایل UUID  
- سرو از طریق endpoint محافظت‌شده یا symlink public/files  

---

## ۲.۱۰ نسخه‌گذاری API

- Base: `/api/v1/`  
- Header اختیاری: `X-App-Version`, `X-Platform: android`  
- Deprecation از طریق `Sunset` header در نسخه‌های بعدی  

---

## ۲.۱۱ مشاهده‌پذیری

- `activity_logs` + فایل `storage/logs/app-YYYY-MM-DD.log`  
- Crashlytics سمت کلاینت  
- Health endpoints برای پنل  
- متریک ساده: latency، error rate، AI cost proxy  

---

## ۲.۱۲ استقرار (Shared Hosting)

```
public_html/
  api/          → backend/public (index.php + .htaccess)
  admin/        → admin panel
  .env          → خارج از web root ترجیحاً
```

`.htaccess`: rewrite به index.php، بلاک کردن config/storage

---

## ۲.۱۳ تصمیم‌های معماری کلیدی (ADR خلاصه)

| ADR | تصمیم | دلیل |
|-----|--------|------|
| ADR-001 | Pure PHP modular | سازگار با هاست اشتراکی بدون Composer اجباری سنگین* |
| ADR-002 | AI فقط سرور | امنیت توکن |
| ADR-003 | Room + Remote | آفلاین هشدار |
| ADR-004 | FCM data+notification | full-screen control |
| ADR-005 | Shamsi lib سمت کلاینت + ذخیره UTC/Gregorian در DB | یکپارچگی زمانی |

\* Composer اختیاری برای JWT lib؛ در صورت عدم امکان، JWT pure PHP پیاده شده است.

---

*معماری: Senior PHP + Senior Android + DevOps + Database Architect*
