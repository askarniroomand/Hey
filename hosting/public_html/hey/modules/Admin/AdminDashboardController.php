<?php
declare(strict_types=1);

namespace Hey\Modules\Admin;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Services\HealthService;
use Hey\Services\OneApiService;

final class AdminDashboardController
{
    public function stats(Request $request): void
    {
        $kpi = [
            'total_users' => (int) Database::fetch('SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL')['c'],
            'online_users' => (int) Database::fetch(
                'SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL AND last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)'
            )['c'],
            'total_reminders' => (int) Database::fetch('SELECT COUNT(*) c FROM reminders WHERE deleted_at IS NULL')['c'],
            'pending_reminders' => (int) Database::fetch(
                "SELECT COUNT(*) c FROM reminders WHERE deleted_at IS NULL AND status='pending'"
            )['c'],
            'notifications_sent_24h' => (int) Database::fetch(
                "SELECT COUNT(*) c FROM notification_logs WHERE status='sent' AND sent_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)"
            )['c'],
            'ad_impressions_24h' => (int) Database::fetch(
                "SELECT COUNT(*) c FROM ad_impressions WHERE event='impression' AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)"
            )['c'],
            'ad_clicks_24h' => (int) Database::fetch(
                "SELECT COUNT(*) c FROM ad_impressions WHERE event='click' AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)"
            )['c'],
            'ai_requests_24h' => (int) Database::fetch(
                'SELECT COUNT(*) c FROM ai_usage WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)'
            )['c'],
            'ai_tokens_24h' => (int) Database::fetch(
                'SELECT COALESCE(SUM(tokens_in+tokens_out),0) c FROM ai_usage WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)'
            )['c'],
        ];

        $growth = Database::fetchAll(
            'SELECT DATE(created_at) d, COUNT(*) c FROM users
             WHERE deleted_at IS NULL AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)
             GROUP BY DATE(created_at) ORDER BY d ASC'
        );

        $health = (new HealthService())->checkAll();
        // one_api already included; may be slow — acceptable for admin

        Response::success([
            'kpi' => $kpi,
            'growth_30d' => $growth,
            'health' => $health,
        ]);
    }

    public function users(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));
        $offset = ($page - 1) * $perPage;
        $q = $request->query('q');

        $where = 'deleted_at IS NULL';
        $params = [];
        if ($q) {
            $where .= ' AND (full_name LIKE ? OR mobile LIKE ? OR city LIKE ?)';
            $params = ["%{$q}%", "%{$q}%", "%{$q}%"];
        }
        $total = (int) Database::fetch("SELECT COUNT(*) c FROM users WHERE {$where}", $params)['c'];
        $items = Database::fetchAll(
            "SELECT id, uuid, mobile, full_name, age, gender, city, is_active, onboarding_done, last_seen_at, created_at
             FROM users WHERE {$where} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        Response::paginated($items, $page, $perPage, $total);
    }

    public function toggleUser(Request $request): void
    {
        $id = (int) $request->getAttribute('id');
        $user = Database::fetch('SELECT id, is_active FROM users WHERE id=? AND deleted_at IS NULL', [$id]);
        if (!$user) {
            Response::error('کاربر یافت نشد', 404);
        }
        $new = (int) $user['is_active'] ? 0 : 1;
        Database::update('users', ['is_active' => $new], 'id = :id', ['id' => $id]);
        Response::success(['is_active' => (bool) $new], 'وضعیت کاربر تغییر کرد');
    }

    public function reminders(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));
        $offset = ($page - 1) * $perPage;
        $total = (int) Database::fetch('SELECT COUNT(*) c FROM reminders WHERE deleted_at IS NULL')['c'];
        $items = Database::fetchAll(
            "SELECT r.id, r.title, r.due_at, r.status, r.priority, r.source, u.full_name, u.mobile
             FROM reminders r JOIN users u ON u.id = r.user_id
             WHERE r.deleted_at IS NULL
             ORDER BY r.id DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        Response::paginated($items, $page, $perPage, $total);
    }

    public function aiAnalyze(Request $request): void
    {
        $adminId = (int) $request->adminId();
        $stats = [
            'users' => Database::fetch('SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL'),
            'inactive_7d' => Database::fetch(
                'SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL AND (last_seen_at IS NULL OR last_seen_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY))'
            ),
            'ai_errors' => Database::fetch(
                'SELECT COUNT(*) c FROM ai_usage WHERE success=0 AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)'
            ),
            'top_errors' => Database::fetchAll(
                "SELECT error_message, COUNT(*) c FROM ai_usage
                 WHERE success=0 AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)
                 GROUP BY error_message ORDER BY c DESC LIMIT 5"
            ),
            'ads' => Database::fetch('SELECT SUM(impression_count) imp, SUM(click_count) clk FROM ads'),
        ];

        $prompt = "تو مشاور محصول DevDasht برای اپ Hey هستی. آمار زیر را به فارسی تحلیل کن، مشکلات را بگو و پیشنهاد عملی بده:\n" .
            json_encode($stats, JSON_UNESCAPED_UNICODE);

        $ai = new OneApiService();
        $result = $ai->chat([
            ['role' => 'system', 'content' => 'پاسخ مدیرانه، کوتاه، بولت‌پوینت فارسی.'],
            ['role' => 'user', 'content' => $prompt],
        ], \Hey\Core\Env::get('ONE_API_MODEL_ADVANCED', 'gpt-4.1-mini'), 0.4, null, $adminId, 'admin_analyze');

        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطای AI', 502);
        }
        Response::success(['analysis' => $result['content'], 'stats' => $stats]);
    }

    public function generateNotificationCopy(Request $request): void
    {
        $topic = (string) ($request->input('topic') ?? 'یادآوری عمومی');
        $ai = new OneApiService();
        $result = $ai->chat([
            ['role' => 'system', 'content' => 'متن اعلان پوش فارسی کوتاه و جذاب برای اپ Hey بنویس. JSON: {"title":"","body":""}'],
            ['role' => 'user', 'content' => $topic],
        ], \Hey\Core\Env::get('ONE_API_MODEL', 'gpt-4.1-nano'), 0.7, null, (int) $request->adminId(), 'admin_notif_copy');

        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطای AI', 502);
        }
        $parsed = null;
        if (preg_match('/\{.*\}/s', (string) $result['content'], $m)) {
            $parsed = json_decode($m[0], true);
        }
        Response::success(['raw' => $result['content'], 'parsed' => $parsed]);
    }

    public function settings(Request $request): void
    {
        if ($request->method() === 'GET') {
            Response::success(Database::fetchAll('SELECT * FROM settings ORDER BY group_name, key_name'));
        }
        $key = (string) $request->input('key_name');
        $value = $request->input('value');
        if ($key === '') {
            Response::error('key_name الزامی است', 422);
        }
        $exists = Database::fetch('SELECT id FROM settings WHERE key_name=?', [$key]);
        if ($exists) {
            Database::update('settings', ['value' => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE)], 'key_name = :k', ['k' => $key]);
        } else {
            Database::insert('settings', [
                'key_name' => $key,
                'value' => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE),
                'type' => 'string',
                'group_name' => $request->input('group_name') ?? 'general',
            ]);
        }
        Response::success(null, 'تنظیمات ذخیره شد');
    }

    public function logs(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 50)));
        $offset = ($page - 1) * $perPage;
        $total = (int) Database::fetch('SELECT COUNT(*) c FROM activity_logs')['c'];
        $items = Database::fetchAll(
            "SELECT * FROM activity_logs ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}"
        );
        Response::paginated($items, $page, $perPage, $total);
    }

    public function notifications(Request $request): void
    {
        if ($request->method() === 'GET') {
            $items = Database::fetchAll('SELECT * FROM notifications ORDER BY id DESC LIMIT 100');
            Response::success($items);
        }

        $title = (string) $request->input('title');
        $body = (string) $request->input('body');
        if ($title === '' || $body === '') {
            Response::error('عنوان و متن الزامی است', 422);
        }
        $id = Database::insert('notifications', [
            'title' => $title,
            'body' => $body,
            'image_url' => $request->input('image_url'),
            'data_json' => $request->input('data') ? json_encode($request->input('data'), JSON_UNESCAPED_UNICODE) : null,
            'target_type' => $request->input('target_type') ?? 'all',
            'target_filter' => $request->input('target_filter') ? json_encode($request->input('target_filter'), JSON_UNESCAPED_UNICODE) : null,
            'status' => $request->input('scheduled_at') ? 'scheduled' : 'draft',
            'scheduled_at' => $request->input('scheduled_at'),
            'created_by' => $request->adminId(),
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        if ($request->input('send_now')) {
            $this->dispatchNotification($id);
        }

        Response::success(Database::fetch('SELECT * FROM notifications WHERE id=?', [$id]), 'اعلان ایجاد شد', 201);
    }

    public function sendNotification(Request $request): void
    {
        $id = (int) $request->getAttribute('id');
        $this->dispatchNotification($id);
        Response::success(null, 'ارسال شروع شد');
    }

    public function ads(Request $request): void
    {
        if ($request->method() === 'GET') {
            Response::success(Database::fetchAll('SELECT * FROM ads ORDER BY id DESC'));
        }
        $id = Database::insert('ads', [
            'title' => (string) $request->input('title'),
            'type' => (string) ($request->input('type') ?? 'banner'),
            'content' => $request->input('content'),
            'image_url' => $request->input('image_url'),
            'click_url' => $request->input('click_url'),
            'placement' => $request->input('placement') ?? 'home',
            'target_gender' => $request->input('target_gender') ?? 'all',
            'start_at' => $request->input('start_at'),
            'end_at' => $request->input('end_at'),
            'is_active' => (int) ($request->input('is_active') ?? 0),
            'priority' => (int) ($request->input('priority') ?? 0),
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        Response::success(Database::fetch('SELECT * FROM ads WHERE id=?', [$id]), 'تبلیغ ایجاد شد', 201);
    }

    public function toggleAd(Request $request): void
    {
        $id = (int) $request->getAttribute('id');
        $ad = Database::fetch('SELECT id, is_active FROM ads WHERE id=?', [$id]);
        if (!$ad) {
            Response::error('تبلیغ یافت نشد', 404);
        }
        $new = (int) $ad['is_active'] ? 0 : 1;
        Database::update('ads', ['is_active' => $new], 'id = :id', ['id' => $id]);
        Response::success(['is_active' => (bool) $new]);
    }

    private function dispatchNotification(int $id): void
    {
        $n = Database::fetch('SELECT * FROM notifications WHERE id=?', [$id]);
        if (!$n) {
            Response::error('اعلان یافت نشد', 404);
        }
        Database::update('notifications', ['status' => 'sending'], 'id = :id', ['id' => $id]);

        $tokens = Database::fetchAll(
            "SELECT d.fcm_token, d.user_id, d.device_id FROM user_devices d
             JOIN users u ON u.id = d.user_id
             WHERE d.is_active=1 AND d.fcm_token IS NOT NULL AND u.deleted_at IS NULL AND u.is_active=1"
        );

        $fcm = new \Hey\Services\FcmService();
        $tokenList = array_values(array_filter(array_column($tokens, 'fcm_token')));
        $result = $fcm->sendToTokens($tokenList, $n['title'], $n['body'], ['notification_id' => (string) $id]);

        foreach ($tokens as $t) {
            Database::insert('notification_logs', [
                'notification_id' => $id,
                'user_id' => $t['user_id'],
                'device_id' => $t['device_id'],
                'fcm_token' => $t['fcm_token'],
                'status' => !empty($result['success']) ? 'sent' : 'failed',
                'error_message' => $result['error'] ?? null,
                'sent_at' => gmdate('Y-m-d H:i:s'),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        Database::update('notifications', [
            'status' => 'sent',
            'sent_at' => gmdate('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $id]);
    }
}
