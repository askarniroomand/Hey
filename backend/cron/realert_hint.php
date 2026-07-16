<?php
declare(strict_types=1);

/**
 * سرور-ساید: هشدارهای missed که اخیراً بدون done مانده‌اند را برای FCM یادآوری علامت می‌زند.
 * re-alert اصلی روی کلاینت (AlarmManager) انجام می‌شود.
 */
use Hey\Core\Database;
use Hey\Services\FcmService;

$stale = Database::fetchAll(
    "SELECT r.id, r.title, r.user_id FROM reminders r
     WHERE r.deleted_at IS NULL
       AND r.status = 'missed'
       AND r.updated_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)
       AND r.updated_at <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 MINUTE)
     LIMIT 20"
);

if (!$stale) {
    return;
}

$fcm = new FcmService();
foreach ($stale as $r) {
    $tokens = Database::fetchAll(
        'SELECT fcm_token FROM user_devices WHERE user_id=? AND is_active=1 AND fcm_token IS NOT NULL',
        [$r['user_id']]
    );
    $list = array_column($tokens, 'fcm_token');
    if ($list) {
        $fcm->sendToTokens(
            $list,
            'یادآوری مجدد: ' . $r['title'],
            'هنوز این کار انجام نشده. دشتی یادت انداخت 🌟',
            ['type' => 'realert', 'reminder_id' => (string) $r['id']]
        );
    }
}
