<?php
declare(strict_types=1);

namespace Hey\Modules\User;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Core\Validator;
use Hey\Services\FileService;
use Hey\Services\PasswordService;
use function Hey\Core\now_utc;

final class UserController
{
    public function updateProfile(Request $request): void
    {
        $userId = (int) $request->userId();
        $v = Validator::make($request->all())->validate([
            'full_name' => 'min:2|max:100',
            'age' => 'integer|min:1|max:120',
            'gender' => 'in:male,female,prefer_not',
            'city' => 'max:80',
        ]);
        $v->abortIfFailed();
        $data = $v->validated();

        $update = ['updated_at' => now_utc()];
        foreach (['full_name', 'age', 'gender', 'city'] as $f) {
            if (array_key_exists($f, $data) && $data[$f] !== null && $data[$f] !== '') {
                $update[$f] = $f === 'age' ? (int) $data[$f] : $data[$f];
            }
        }
        Database::update('users', $update, 'id = :id', ['id' => $userId]);
        Response::success($this->getUser($userId), 'پروفایل به‌روزرسانی شد');
    }

    public function onboarding(Request $request): void
    {
        $userId = (int) $request->userId();
        $v = Validator::make($request->all())->validate([
            'full_name' => 'required|min:2|max:100',
            'age' => 'required|integer|min:1|max:120',
            'gender' => 'required|in:male,female,prefer_not',
            'theme_mode' => 'required|in:light,dark,system',
            'theme_color' => 'max:30',
            'assistant_voice' => 'max:50',
            'assistant_persona' => 'required|in:humor,formal,friendly,gamer,teacher,robot,grandma,boss',
            'calendar_type' => 'in:jalali,gregorian,hijri',
        ]);
        $v->abortIfFailed();
        $data = $v->validated();

        Database::update('users', [
            'full_name' => $data['full_name'],
            'age' => (int) $data['age'],
            'gender' => $data['gender'],
            'onboarding_done' => 1,
            'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $userId]);

        Database::update('user_settings', [
            'theme_mode' => $data['theme_mode'],
            'theme_color' => $data['theme_color'] ?? 'purple',
            'assistant_voice' => $data['assistant_voice'] ?? 'default_fa',
            'assistant_persona' => $data['assistant_persona'],
            'calendar_type' => $data['calendar_type'] ?? 'jalali',
            'updated_at' => now_utc(),
        ], 'user_id = :id', ['id' => $userId]);

        Response::success($this->getUser($userId), 'راه‌اندازی اولیه تکمیل شد');
    }

    public function updateSettings(Request $request): void
    {
        $userId = (int) $request->userId();
        $allowed = [
            'theme_mode' => 'in:light,dark,system',
            'theme_color' => 'max:30',
            'assistant_voice' => 'max:50',
            'assistant_persona' => 'in:humor,formal,friendly,gamer,teacher,robot,grandma,boss',
            'calendar_type' => 'in:jalali,gregorian,hijri',
            'default_snooze_min' => 'integer|min:1|max:1440',
            'tts_enabled' => 'in:0,1',
            'vibrate_enabled' => 'in:0,1',
            'flash_enabled' => 'in:0,1',
        ];
        $input = $request->all();
        $update = [];
        foreach ($allowed as $field => $rule) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            $v = Validator::make([$field => $input[$field]])->validate([$field => $rule]);
            $v->abortIfFailed();
            $update[$field] = $input[$field];
        }
        if ($update === []) {
            Response::error('هیچ تنظیم معتبری ارسال نشد', 422);
        }
        $update['updated_at'] = now_utc();
        Database::update('user_settings', $update, 'user_id = :id', ['id' => $userId]);
        Response::success(Database::fetch('SELECT * FROM user_settings WHERE user_id = ?', [$userId]), 'تنظیمات ذخیره شد');
    }

    public function uploadAvatar(Request $request): void
    {
        $userId = (int) $request->userId();
        $file = $request->file('avatar') ?? $request->file('file');
        if (!$file) {
            Response::error('فایل تصویر ارسال نشده است', 422);
        }
        $service = new FileService();
        $result = $service->storeUpload($file, $userId, 'avatars');
        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطا در آپلود', 400);
        }
        Database::update('users', [
            'avatar' => $result['file']['path'],
            'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $userId]);
        Response::success($this->getUser($userId), 'تصویر پروفایل به‌روز شد');
    }

    public function changePassword(Request $request): void
    {
        $userId = (int) $request->userId();
        $v = Validator::make($request->all())->validate([
            'current_password' => 'required',
            'new_password' => 'required|password|min:6',
        ]);
        $v->abortIfFailed();
        $data = $v->validated();

        $user = Database::fetch('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        $ps = new PasswordService();
        if (!$ps->verify((string) $data['current_password'], $user['password_hash'])) {
            Response::error('رمز فعلی اشتباه است', 400);
        }
        Database::update('users', [
            'password_hash' => $ps->hash((string) $data['new_password']),
            'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $userId]);
        Response::success(null, 'رمز عبور تغییر کرد');
    }

    public function registerDevice(Request $request): void
    {
        $userId = (int) $request->userId();
        $v = Validator::make($request->all())->validate([
            'device_id' => 'required|max:100',
            'fcm_token' => 'max:512',
        ]);
        $v->abortIfFailed();
        $data = $v->validated();

        $existing = Database::fetch(
            'SELECT id, fcm_token FROM user_devices WHERE user_id = ? AND device_id = ?',
            [$userId, $data['device_id']]
        );
        $newFcm = isset($data['fcm_token']) && $data['fcm_token'] !== ''
            ? (string) $data['fcm_token']
            : null;
        $payload = [
            'platform' => 'android',
            'app_version' => $request->header('x-app-version'),
            'is_active' => 1,
            'last_seen_at' => now_utc(),
            'updated_at' => now_utc(),
        ];
        // توکن خالی، توکن قبلی را پاک نکند
        if ($newFcm !== null) {
            $payload['fcm_token'] = $newFcm;
        }
        if ($existing) {
            Database::update('user_devices', $payload, 'id = :id', ['id' => (int) $existing['id']]);
        } else {
            Database::insert('user_devices', array_merge($payload, [
                'user_id' => $userId,
                'device_id' => $data['device_id'],
                'fcm_token' => $newFcm,
                'created_at' => now_utc(),
            ]));
        }
        Response::success(['ok' => true], 'دستگاه ثبت شد');
    }

    /**
     * اعلان‌های ارسالی از پنل مدیریت — اپ برای نمایش/نوتیف محلی پول می‌کند
     * (حتی وقتی FCM پیکربندی نشده باشد).
     */
    public function broadcasts(Request $request): void
    {
        $sinceId = (int) ($request->query('since_id') ?? 0);
        $items = Database::fetchAll(
            "SELECT id, title, body, image_url, data_json, status, sent_at, created_at
             FROM notifications
             WHERE status IN ('sent', 'sending')
               AND id > ?
               AND (target_type IS NULL OR target_type = 'all' OR target_type = '')
             ORDER BY id ASC
             LIMIT 50",
            [$sinceId]
        );
        $out = array_map(static function (array $n): array {
            return [
                'id' => (int) $n['id'],
                'title' => $n['title'],
                'body' => $n['body'],
                'image_url' => $n['image_url'] ?? null,
                'sent_at' => $n['sent_at'] ?? $n['created_at'],
                'created_at' => $n['created_at'],
            ];
        }, $items);
        Response::success($out);
    }

    public function dashboard(Request $request): void
    {
        $userId = (int) $request->userId();
        $now = now_utc();
        $today = gmdate('Y-m-d');
        $tomorrow = gmdate('Y-m-d', strtotime('+1 day'));
        $weekEnd = gmdate('Y-m-d H:i:s', strtotime('+7 days'));

        $counts = [
            'today' => (int) Database::fetch(
                "SELECT COUNT(*) AS c FROM reminders WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed') AND DATE(due_at)=?",
                [$userId, $today]
            )['c'],
            'tomorrow' => (int) Database::fetch(
                "SELECT COUNT(*) AS c FROM reminders WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed') AND DATE(due_at)=?",
                [$userId, $tomorrow]
            )['c'],
            'week' => (int) Database::fetch(
                "SELECT COUNT(*) AS c FROM reminders WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed') AND due_at BETWEEN ? AND ?",
                [$userId, $now, $weekEnd]
            )['c'],
            'overdue' => (int) Database::fetch(
                "SELECT COUNT(*) AS c FROM reminders WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed','missed') AND due_at < ?",
                [$userId, $now]
            )['c'],
        ];

        $upcoming = Database::fetchAll(
            "SELECT id, uuid, title, due_at, priority, color, icon, status
             FROM reminders
             WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed')
             ORDER BY due_at ASC LIMIT 10",
            [$userId]
        );

        $chart = Database::fetchAll(
            "SELECT DATE(action_at) AS d, action, COUNT(*) AS c
             FROM reminder_completions
             WHERE user_id=? AND action_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)
             GROUP BY DATE(action_at), action
             ORDER BY d ASC",
            [$userId]
        );

        Response::success([
            'counts' => $counts,
            'upcoming' => $upcoming,
            'chart_last_7_days' => $chart,
        ]);
    }

    private function getUser(int $userId): array
    {
        $user = Database::fetch(
            'SELECT id, uuid, mobile, full_name, age, gender, city, avatar, onboarding_done, created_at FROM users WHERE id=?',
            [$userId]
        );
        $settings = Database::fetch('SELECT * FROM user_settings WHERE user_id=?', [$userId]);
        $user['settings'] = $settings;
        $user['onboarding_done'] = (bool) $user['onboarding_done'];
        return $user;
    }
}
