# بخش ۵ — مشخصات REST API v1

Base URL: `https://your-domain.com/api` (DocumentRoot → `backend/public`)

## قرارداد پاسخ

```json
{
  "success": true,
  "message": "موفق",
  "data": {},
  "meta": { "timestamp": "UTC", "version": "v1" }
}
```

خطا: `success=false` + `code` + `errors`

## احراز هویت

`Authorization: Bearer <access_token>`

| Method | Path | Auth | توضیح |
|--------|------|------|--------|
| POST | `/v1/auth/register` | — | ثبت‌نام |
| POST | `/v1/auth/login` | — | ورود |
| POST | `/v1/auth/refresh` | — | تمدید توکن |
| POST | `/v1/auth/logout` | ✓ | خروج |
| GET | `/v1/auth/me` | ✓ | پروفایل |

## کاربر

| Method | Path | توضیح |
|--------|------|--------|
| PUT | `/v1/user/profile` | ویرایش پروفایل |
| POST | `/v1/user/onboarding` | راه‌اندازی اولیه |
| PUT | `/v1/user/settings` | تنظیمات |
| POST | `/v1/user/avatar` | آپلود آواتار (multipart) |
| POST | `/v1/user/password` | تغییر رمز |
| POST | `/v1/user/device` | ثبت FCM |
| GET | `/v1/user/dashboard` | داشبورد |

## هشدارها

| Method | Path | توضیح |
|--------|------|--------|
| GET | `/v1/reminders` | لیست (page, status, from, to, q) |
| GET | `/v1/reminders/today` | امروز |
| GET | `/v1/reminders/{id}` | جزئیات |
| POST | `/v1/reminders` | ایجاد |
| PUT | `/v1/reminders/{id}` | ویرایش |
| DELETE | `/v1/reminders/{id}` | حذف نرم |
| POST | `/v1/reminders/{id}/action` | done/snooze/missed/dismiss |
| POST | `/v1/reminders/{id}/attach` | پیوست فایل |

### بدنه ایجاد هشدار

```json
{
  "title": "ملاقات دکتر",
  "description": "کلینیک آزادی",
  "due_at": "2026-07-17 14:30:00",
  "priority": "high",
  "color": "#7C4DFF",
  "icon": "health",
  "alerts": ["at_time", "10m", "1h"],
  "repeat_type": "none",
  "location_name": "تهران"
}
```

## AI (توکن فقط سرور)

| Method | Path | توضیح |
|--------|------|--------|
| POST | `/v1/ai/chat` | گفتگو با دشتی |
| POST | `/v1/ai/parse-reminder` | NLP → ساختار هشدار |
| GET/POST | `/v1/ai/digest?period=day\|week\|month` | خلاصه |
| GET | `/v1/ai/habits` | عادت‌ها |
| POST | `/v1/ai/analyze-behavior` | تحلیل رفتار |
| POST | `/v1/ai/suggest-schedule` | پیشنهاد برنامه |
| GET | `/v1/ai/conversations` | لیست گفتگو |
| GET | `/v1/ai/conversations/{id}/messages` | پیام‌ها |

## سایر

| Method | Path | توضیح |
|--------|------|--------|
| GET | `/v1/categories` | دسته‌ها |
| GET | `/v1/ads` | تبلیغات فعال |
| POST | `/v1/ads/event` | impression/click |
| GET | `/v1/app/version` | بررسی آپدیت |
| GET | `/v1/app/settings` | تنظیمات عمومی |
| GET | `/v1/health` | ping |

## Admin

| Method | Path | توضیح |
|--------|------|--------|
| POST | `/v1/admin/auth/login` | ورود مدیر |
| GET | `/v1/admin/dashboard` | KPI + health |
| GET | `/v1/admin/users` | کاربران |
| POST | `/v1/admin/users/{id}/toggle` | فعال/غیرفعال |
| GET | `/v1/admin/reminders` | همه هشدارها |
| POST | `/v1/admin/ai/analyze` | تحلیل AI |
| POST | `/v1/admin/ai/notification-copy` | متن اعلان |
| GET/POST | `/v1/admin/settings` | تنظیمات |
| GET | `/v1/admin/logs` | لاگ |
| GET/POST | `/v1/admin/notifications` | اعلان |
| POST | `/v1/admin/notifications/{id}/send` | ارسال |
| GET/POST | `/v1/admin/ads` | تبلیغات |
| POST | `/v1/admin/ads/{id}/toggle` | روشن/خاموش |

جزئیات کامل: [openapi.yaml](openapi.yaml)
