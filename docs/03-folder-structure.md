# بخش ۳ — ساختار کامل پوشه‌ها

## ۳.۱ ریشه

```
Hey/
├── README.md
├── docs/
├── database/
├── backend/
├── admin/
└── android/
```

## ۳.۲ docs/

```
docs/
├── 01-analysis.md
├── 02-architecture.md
├── 03-folder-structure.md
├── 04-erd.md
├── 05-api.md
├── 06-ai.md
├── 07-security.md
├── 08-roadmap.md
└── openapi.yaml
```

## ۳.۳ database/

```
database/
├── schema.sql                 # اسکیمای کامل
├── erd.mmd                    # Mermaid ERD
├── migrations/
│   ├── 001_init.sql
│   ├── 002_indexes.sql
│   └── 003_procedures.sql
└── seeds/
    └── seed.sql               # نقش‌ها، ادمین، تنظیمات
```

## ۳.۴ backend/

```
backend/
├── public/
│   ├── index.php
│   ├── .htaccess
│   └── assets/
├── config/
│   ├── .env.example
│   ├── app.php
│   ├── database.php
│   ├── ai.php
│   ├── fcm.php
│   └── cors.php
├── core/
│   ├── App.php
│   ├── Router.php
│   ├── Request.php
│   ├── Response.php
│   ├── Database.php
│   ├── Validator.php
│   ├── Container.php
│   ├── Env.php
│   └── Helpers.php
├── middleware/
│   ├── AuthMiddleware.php
│   ├── AdminMiddleware.php
│   ├── RateLimitMiddleware.php
│   ├── CorsMiddleware.php
│   └── JsonBodyMiddleware.php
├── modules/
│   ├── Auth/
│   ├── User/
│   ├── Reminder/
│   ├── Category/
│   ├── Calendar/
│   ├── AI/
│   ├── Notification/
│   ├── Ads/
│   ├── AppVersion/
│   ├── File/
│   ├── Admin/
│   ├── Report/
│   ├── Log/
│   ├── Backup/
│   ├── Role/
│   └── Health/
├── services/
│   ├── JwtService.php
│   ├── OneApiService.php
│   ├── FcmService.php
│   ├── PasswordService.php
│   ├── FileService.php
│   ├── RateLimiter.php
│   └── HealthService.php
├── utils/
│   ├── PersianDate.php
│   ├── Str.php
│   └── Arr.php
├── routes/
│   ├── api.php
│   └── admin.php
├── cron/
│   ├── runner.php
│   ├── push_scheduled.php
│   ├── cleanup.php
│   ├── backup.php
│   ├── ai_digest.php
│   └── health.php
├── storage/
│   ├── logs/
│   ├── cache/
│   ├── uploads/
│   └── backups/
└── bootstrap.php
```

## ۳.۵ admin/

```
admin/
├── index.php
├── login.php
├── logout.php
├── assets/
│   ├── css/admin.css
│   ├── js/admin.js
│   ├── js/charts.js
│   └── img/
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── sidebar.php
│   ├── auth.php
│   └── config.php
├── components/
│   ├── stat-card.php
│   ├── table.php
│   └── ai-chat-widget.php
├── pages/
│   ├── dashboard.php
│   ├── users.php
│   ├── reminders.php
│   ├── ads.php
│   ├── notifications.php
│   ├── versions.php
│   ├── settings.php
│   ├── api-keys.php
│   ├── ai-center.php
│   ├── reports.php
│   ├── logs.php
│   ├── backups.php
│   ├── files.php
│   ├── roles.php
│   └── permissions.php
└── api/
    └── proxy.php              # فراخوانی امن API
```

## ۳.۶ android/

```
android/
├── settings.gradle.kts
├── build.gradle.kts
├── gradle.properties
├── app/
│   ├── build.gradle.kts
│   ├── proguard-rules.pro
│   └── src/main/
│       ├── AndroidManifest.xml
│       ├── java/ir/devdasht/hey/
│       │   ├── HeyApp.kt
│       │   ├── MainActivity.kt
│       │   ├── di/
│       │   ├── core/
│       │   │   ├── theme/
│       │   │   ├── navigation/
│       │   │   ├── common/
│       │   │   ├── alarm/
│       │   │   ├── tts/
│       │   │   └── widget/
│       │   ├── data/
│       │   │   ├── local/ (Room, DataStore)
│       │   │   ├── remote/ (API, DTO)
│       │   │   └── repository/
│       │   ├── domain/
│       │   │   ├── model/
│       │   │   ├── repository/
│       │   │   └── usecase/
│       │   ├── presentation/
│       │   │   ├── auth/
│       │   │   ├── onboarding/
│       │   │   ├── home/
│       │   │   ├── reminder/
│       │   │   ├── calendar/
│       │   │   ├── ai/
│       │   │   ├── profile/
│       │   │   └── components/
│       │   └── service/
│       │       ├── HeyFirebaseMessagingService.kt
│       │       └── workers/
│       └── res/
│           ├── values/
│           ├── values-fa/
│           ├── xml/
│           └── raw/
```

---

*System Analyst + DevOps*
