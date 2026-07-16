# بخش ۴ — ERD و مدل داده

## ۴.۱ نمودار روابط (Mermaid)

```mermaid
erDiagram
    roles ||--o{ admin_users : has
    roles ||--o{ role_permissions : has
    permissions ||--o{ role_permissions : has

    users ||--o{ user_sessions : has
    users ||--o{ user_devices : has
    users ||--o{ user_settings : has
    users ||--o{ reminders : owns
    users ||--o{ categories : owns
    users ||--o{ ai_conversations : has
    users ||--o{ ai_messages : has
    users ||--o{ notification_logs : receives
    users ||--o{ activity_logs : generates
    users ||--o{ files : uploads
    users ||--o{ user_habits : has
    users ||--o{ ai_usage : consumes

    categories ||--o{ reminders : groups
    reminders ||--o{ reminder_alerts : has
    reminders ||--o{ reminder_attachments : has
    reminders ||--o{ reminder_completions : has

    ai_conversations ||--o{ ai_messages : contains

    ads ||--o{ ad_impressions : tracks
    notifications ||--o{ notification_logs : delivers

    admin_users ||--o{ activity_logs : admin_actions
```

## ۴.۲ موجودیت‌های اصلی

| جدول | توضیح |
|------|--------|
| users | کاربران اپ |
| user_settings | تنظیمات تم، شخصیت، صدا، تقویم |
| user_devices | FCM token و دستگاه |
| user_sessions | refresh tokens |
| categories | دسته‌بندی هشدار |
| reminders | هشدارها |
| reminder_alerts | زمان‌های یادآوری قبل از موعد |
| reminder_attachments | فایل/تصویر |
| reminder_completions | تاریخچه Done/Snooze/Miss |
| ai_conversations | گفتگوها |
| ai_messages | پیام‌ها |
| ai_usage | مصرف توکن/درخواست |
| user_habits | عادت‌های تشخیص‌داده‌شده |
| ads | کمپین‌های تبلیغ |
| ad_impressions | نمایش/کلیک |
| notifications | کمپین اعلان |
| notification_logs | وضعیت ارسال |
| admin_users | مدیران |
| roles / permissions / role_permissions | RBAC |
| app_versions | نسخه‌های اپ |
| settings | تنظیمات سیستمی key-value |
| api_keys | کلیدهای سرویس (رمزنگاری‌شده) |
| activity_logs | لاگ فعالیت |
| files | متادیتای فایل |
| backups | رکورد بکاپ |
| rate_limits | شمارنده rate limit |
| health_checks | سلامت سرویس‌ها |

## ۴.۳ قراردادهای داده

- Charset: `utf8mb4` / Collation: `utf8mb4_unicode_ci`
- زمان‌ها: `DATETIME` UTC در سرور؛ نمایش شمسی در کلاینت/پنل
- Soft delete: `deleted_at` روی users, reminders, categories
- شناسه‌ها: `BIGINT UNSIGNED AUTO_INCREMENT` + در صورت نیاز `uuid CHAR(36)`
- رمز: `password_hash` با `PASSWORD_BCRYPT` cost 12
