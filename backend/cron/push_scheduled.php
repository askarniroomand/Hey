<?php
declare(strict_types=1);

use Hey\Core\Database;
use Hey\Services\FcmService;

$due = Database::fetchAll(
    "SELECT * FROM notifications
     WHERE status='scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= UTC_TIMESTAMP()
     LIMIT 10"
);

$fcm = new FcmService();
foreach ($due as $n) {
    $id = (int) $n['id'];
    Database::update('notifications', ['status' => 'sending'], 'id = :id', ['id' => $id]);

    $tokens = Database::fetchAll(
        "SELECT fcm_token, user_id, device_id FROM user_devices
         WHERE is_active=1 AND fcm_token IS NOT NULL"
    );
    $list = array_column($tokens, 'fcm_token');
    $result = $fcm->sendToTokens($list, $n['title'], $n['body'], ['notification_id' => (string) $id]);

    foreach ($tokens as $t) {
        Database::insert('notification_logs', [
            'notification_id' => $id,
            'user_id' => $t['user_id'],
            'device_id' => $t['device_id'],
            'fcm_token' => $t['fcm_token'],
            'status' => !empty($result['success']) ? 'sent' : 'failed',
            'sent_at' => gmdate('Y-m-d H:i:s'),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    Database::update('notifications', [
        'status' => 'sent',
        'sent_at' => gmdate('Y-m-d H:i:s'),
    ], 'id = :id', ['id' => $id]);
}
