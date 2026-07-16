# راه‌اندازی Firebase برای Hey

## ۱. ساخت پروژه
1. به [Firebase Console](https://console.firebase.google.com) بروید
2. پروژه جدید: `Hey-DevDasht`
3. Android app با package: `ir.devdasht.hey`

## ۲. فایل‌ها
```bash
# دانلود google-services.json از کنسول
cp ~/Downloads/google-services.json android/app/google-services.json
```

نمونه: `android/app/google-services.json.example`

## ۳. فعال‌سازی Gradle
در `android/app/build.gradle.kts` این خطوط را از حالت comment خارج کنید:
```kotlin
id("com.google.gms.google-services")
id("com.google.firebase.crashlytics")
```

در `android/build.gradle.kts` پلاگین‌ها از قبل تعریف شده‌اند.

## ۴. سرویس‌های لازم
| سرویس | کاربرد |
|--------|--------|
| Cloud Messaging (FCM) | اعلان پوش + data |
| Crashlytics | کرش |
| Analytics | رویدادهای پایه |

## ۵. Server Key / FCM
- برای Legacy API: Project Settings → Cloud Messaging → Server key  
- در `backend/config/.env`:
```
FCM_SERVER_KEY=AAAA...
```

## ۶. تست
```kotlin
// بعد از لاگین، توکن FCM از HeyFirebaseMessagingService ذخیره و
// با POST /v1/user/device به سرور ارسال می‌شود.
```

از پنل ادمین یک اعلان تست بفرستید.

## ۷. امنیت
- `google-services.json` را در git عمومی commit نکنید اگر محدودیت دارید
- Server key فقط روی سرور
