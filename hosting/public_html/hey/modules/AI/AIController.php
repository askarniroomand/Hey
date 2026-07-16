<?php
declare(strict_types=1);

namespace Hey\Modules\AI;

use Hey\Core\Database;
use Hey\Core\Env;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Core\Validator;
use Hey\Services\OneApiService;
use Hey\Services\RateLimiter;
use function Hey\Core\now_utc;
use function Hey\Core\uuid_v4;

final class AIController
{
    private const PERSONA_LABELS = [
        'humor' => 'طنز و شوخ‌طبع',
        'formal' => 'رسمی و محترم',
        'friendly' => 'دوستانه و صمیمی',
        'gamer' => 'گیمر و پرانرژی',
        'teacher' => 'استاد و آموزنده',
        'robot' => 'ربات منطقی و دقیق',
        'grandma' => 'مادربزرگ مهربان',
        'boss' => 'رئیس قاطع و منظم',
    ];

    public function chat(Request $request): void
    {
        $userId = (int) $request->userId();
        $this->guardRate($userId);

        $v = Validator::make($request->all())->validate([
            'message' => 'required|min:1|max:4000',
        ]);
        $v->abortIfFailed();

        $ctx = $this->userContext($userId);
        $userReminders = $this->userRemindersBrief($userId);
        $conversationId = $this->resolveConversation($userId, $request->input('conversation_id'), 'chat', $ctx['persona']);

        $system = $this->buildSystemPrompt($ctx, 'chat', $userReminders);
        $history = $this->recentMessages($conversationId, 12);

        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($history as $h) {
            $messages[] = ['role' => $h['role'], 'content' => $h['content']];
        }
        $userMsg = (string) $request->input('message');
        $messages[] = ['role' => 'user', 'content' => $userMsg];

        Database::insert('ai_messages', [
            'conversation_id' => $conversationId,
            'user_id' => $userId,
            'role' => 'user',
            'content' => $userMsg,
            'created_at' => now_utc(),
        ]);

        $ai = new OneApiService();
        $result = $ai->chat($messages, Env::get('ONE_API_MODEL', 'gpt-4.1-nano'), 0.7, $userId, null, 'chat');

        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطای هوش مصنوعی', 502, [], 'AI_ERROR');
        }

        $content = (string) $result['content'];
        $actions = $this->extractActions($content);

        Database::insert('ai_messages', [
            'conversation_id' => $conversationId,
            'user_id' => null,
            'role' => 'assistant',
            'content' => $content,
            'tokens_in' => $result['tokens_in'] ?? null,
            'tokens_out' => $result['tokens_out'] ?? null,
            'model' => $result['model'] ?? null,
            'actions_json' => $actions ? json_encode($actions, JSON_UNESCAPED_UNICODE) : null,
            'created_at' => now_utc(),
        ]);

        // Execute structured actions — always scoped to this user_id only
        $createdReminders = [];
        $updatedReminders = [];
        $deletedReminders = [];
        $listedReminders = [];

        if (is_array($actions)) {
            if (!empty($actions['create_reminder']) && is_array($actions['create_reminder'])) {
                $createdReminders = $this->createFromAction($userId, $actions['create_reminder']);
            }
            if (!empty($actions['create_reminders']) && is_array($actions['create_reminders'])) {
                foreach ($actions['create_reminders'] as $item) {
                    if (is_array($item)) {
                        $createdReminders = array_merge($createdReminders, $this->createFromAction($userId, $item));
                    }
                }
            }
            if (!empty($actions['update_reminder']) && is_array($actions['update_reminder'])) {
                $updatedReminders = $this->updateFromAction($userId, $actions['update_reminder']);
            }
            if (!empty($actions['delete_reminder']) && is_array($actions['delete_reminder'])) {
                $deletedReminders = $this->deleteFromAction($userId, $actions['delete_reminder']);
            }
            if (!empty($actions['list_reminders'])) {
                $listedReminders = $this->userRemindersBrief($userId, 30);
            }
        }

        $reply = $this->stripActionBlock($content);
        $reply = $this->appendActionConfirmations(
            $reply,
            $createdReminders,
            $updatedReminders,
            $deletedReminders,
            $listedReminders
        );

        Response::success([
            'conversation_id' => $conversationId,
            'reply' => $reply,
            'actions' => $actions,
            'created_reminders' => $createdReminders,
            'updated_reminders' => $updatedReminders,
            'deleted_reminders' => $deletedReminders,
            'listed_reminders' => $listedReminders,
            'persona' => $ctx['persona'],
            'assistant_name' => 'DevDasht AI',
        ]);
    }

    public function parseReminder(Request $request): void
    {
        $userId = (int) $request->userId();
        $this->guardRate($userId);

        $v = Validator::make($request->all())->validate([
            'text' => 'required|min:2|max:2000',
        ]);
        $v->abortIfFailed();

        $ctx = $this->userContext($userId);
        $nowTehran = new \DateTime('now', new \DateTimeZone('Asia/Tehran'));
        $system = $this->buildSystemPrompt($ctx, 'parse') . "\n\n" .
            "زمان فعلی کاربر (تهران): " . $nowTehran->format('Y-m-d H:i:s') . "\n" .
            "فقط JSON معتبر برگردان با کلیدهای: title, description, due_at (ISO UTC یا Y-m-d H:i:s), priority, alerts (آرایه preset), confidence, reply_fa";

        $ai = new OneApiService();
        $result = $ai->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => (string) $request->input('text')],
        ], Env::get('ONE_API_MODEL', 'gpt-4.1-nano'), 0.2, $userId, null, 'parse_reminder');

        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطای AI', 502);
        }

        $parsed = $this->parseJsonFromContent((string) $result['content']);
        if (!$parsed) {
            Response::success([
                'parsed' => null,
                'raw' => $result['content'],
                'reply' => 'نتونستم دقیق بفهمم. لطفاً تاریخ و ساعت رو واضح‌تر بگو 🌟',
            ], 'نیاز به شفاف‌سازی');
        }

        Response::success([
            'parsed' => $parsed,
            'reply' => $parsed['reply_fa'] ?? 'این‌طوری ثبت کنم؟',
        ]);
    }

    public function digest(Request $request): void
    {
        $userId = (int) $request->userId();
        $this->guardRate($userId);

        $period = (string) ($request->input('period') ?? $request->query('period', 'day'));
        if (!in_array($period, ['day', 'week', 'month'], true)) {
            Response::error('period باید day|week|month باشد', 422);
        }

        $days = $period === 'day' ? 1 : ($period === 'week' ? 7 : 30);
        $reminders = Database::fetchAll(
            "SELECT title, due_at, status, priority FROM reminders
             WHERE user_id=? AND deleted_at IS NULL AND due_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL {$days} DAY)
             ORDER BY due_at DESC LIMIT 100",
            [$userId]
        );
        $completions = Database::fetchAll(
            "SELECT action, COUNT(*) c FROM reminder_completions
             WHERE user_id=? AND action_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL {$days} DAY)
             GROUP BY action",
            [$userId]
        );

        $ctx = $this->userContext($userId);
        $payload = json_encode(['reminders' => $reminders, 'completions' => $completions], JSON_UNESCAPED_UNICODE);
        $system = $this->buildSystemPrompt($ctx, 'digest') .
            "\nخلاصه {$period} را به فارسی کوتاه و کاربردی بنویس. عادت‌ها و پیشنهاد بهبود بده.";

        $ai = new OneApiService();
        $result = $ai->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $payload],
        ], Env::get('ONE_API_MODEL_ADVANCED', 'gpt-4.1-mini'), 0.5, $userId, null, 'digest_' . $period);

        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطای AI', 502);
        }

        Response::success([
            'period' => $period,
            'summary' => $result['content'],
            'stats' => [
                'reminders_count' => count($reminders),
                'completions' => $completions,
            ],
        ]);
    }

    public function habits(Request $request): void
    {
        $userId = (int) $request->userId();
        $habits = Database::fetchAll(
            'SELECT * FROM user_habits WHERE user_id=? ORDER BY confidence DESC',
            [$userId]
        );
        Response::success($habits);
    }

    public function analyzeBehavior(Request $request): void
    {
        $userId = (int) $request->userId();
        $this->guardRate($userId);

        $stats = Database::fetchAll(
            "SELECT action, COUNT(*) c, AVG(CASE WHEN snooze_minutes IS NOT NULL THEN snooze_minutes END) avg_snooze
             FROM reminder_completions WHERE user_id=? AND action_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)
             GROUP BY action",
            [$userId]
        );
        $missedByHour = Database::fetchAll(
            "SELECT HOUR(action_at) h, COUNT(*) c FROM reminder_completions
             WHERE user_id=? AND action='missed' AND action_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)
             GROUP BY HOUR(action_at) ORDER BY c DESC LIMIT 5",
            [$userId]
        );

        $ctx = $this->userContext($userId);
        $system = $this->buildSystemPrompt($ctx, 'behavior') .
            "\nتحلیل رفتار و فراموشی کاربر را به فارسی بده. JSON اختیاری با habits:[{habit_key,title,description,confidence}]";

        $ai = new OneApiService();
        $result = $ai->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => json_encode(['stats' => $stats, 'missed_hours' => $missedByHour], JSON_UNESCAPED_UNICODE)],
        ], Env::get('ONE_API_MODEL_ADVANCED', 'gpt-4.1-mini'), 0.4, $userId, null, 'behavior');

        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطای AI', 502);
        }

        $parsed = $this->parseJsonFromContent((string) $result['content']);
        if (!empty($parsed['habits']) && is_array($parsed['habits'])) {
            foreach ($parsed['habits'] as $h) {
                if (empty($h['habit_key']) || empty($h['title'])) {
                    continue;
                }
                $exists = Database::fetch(
                    'SELECT id FROM user_habits WHERE user_id=? AND habit_key=?',
                    [$userId, $h['habit_key']]
                );
                $data = [
                    'title' => $h['title'],
                    'description' => $h['description'] ?? null,
                    'confidence' => $h['confidence'] ?? 0.5,
                    'meta' => json_encode($h, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now_utc(),
                ];
                if ($exists) {
                    Database::update('user_habits', $data, 'id = :id', ['id' => (int) $exists['id']]);
                } else {
                    Database::insert('user_habits', array_merge($data, [
                        'user_id' => $userId,
                        'habit_key' => $h['habit_key'],
                        'detected_at' => now_utc(),
                    ]));
                }
            }
        }

        Response::success([
            'analysis' => $this->stripActionBlock((string) $result['content']),
            'raw_stats' => ['stats' => $stats, 'missed_hours' => $missedByHour],
        ]);
    }

    public function suggestSchedule(Request $request): void
    {
        $userId = (int) $request->userId();
        $this->guardRate($userId);

        $pending = Database::fetchAll(
            "SELECT title, due_at, priority FROM reminders
             WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed')
             ORDER BY due_at ASC LIMIT 30",
            [$userId]
        );
        $ctx = $this->userContext($userId);
        $system = $this->buildSystemPrompt($ctx, 'schedule') .
            "\nبرنامه روزانه/بهتر زمان‌بندی را به فارسی پیشنهاد بده.";

        $ai = new OneApiService();
        $result = $ai->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => json_encode($pending, JSON_UNESCAPED_UNICODE)],
        ], Env::get('ONE_API_MODEL', 'gpt-4.1-nano'), 0.5, $userId, null, 'suggest_schedule');

        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطای AI', 502);
        }
        Response::success(['suggestion' => $result['content'], 'based_on' => count($pending)]);
    }

    public function conversations(Request $request): void
    {
        $userId = (int) $request->userId();
        $list = Database::fetchAll(
            'SELECT id, uuid, title, persona, context_type, created_at, updated_at
             FROM ai_conversations WHERE user_id=? ORDER BY updated_at DESC LIMIT 50',
            [$userId]
        );
        Response::success($list);
    }

    public function messages(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $conv = Database::fetch(
            'SELECT id FROM ai_conversations WHERE id=? AND user_id=?',
            [$id, $userId]
        );
        if (!$conv) {
            Response::error('گفتگو یافت نشد', 404);
        }
        $msgs = Database::fetchAll(
            "SELECT id, role, content, created_at FROM ai_messages
             WHERE conversation_id=? AND role IN ('user','assistant') ORDER BY id ASC LIMIT 200",
            [$id]
        );
        Response::success($msgs);
    }

    // ─── helpers ───────────────────────────────────────────

    private function guardRate(int $userId): void
    {
        try {
            $limiter = new RateLimiter();
            if (!$limiter->checkAi($userId)) {
                Response::error('سقف درخواست هوش مصنوعی پر شده. کمی صبر کن.', 429, [], 'AI_RATE_LIMIT');
            }
            // daily hard cap
            $row = Database::fetch("SELECT value FROM settings WHERE key_name='ai_daily_limit_user'");
            $limit = (int) ($row['value'] ?? 50);
            $used = (int) Database::fetch(
                'SELECT COUNT(*) c FROM ai_usage WHERE user_id=? AND success=1 AND DATE(created_at)=UTC_DATE()',
                [$userId]
            )['c'];
            if ($used >= $limit) {
                Response::error('سهمیه روزانه هوش مصنوعی تمام شده است.', 429, [], 'AI_DAILY_LIMIT');
            }
        } catch (\Throwable $e) {
            // اگر جداول rate/settings موقتاً مشکل داشت، AI را قطع نکن
            error_log('[AI guardRate] ' . $e->getMessage());
        }
    }

    private function userContext(int $userId): array
    {
        $user = Database::fetch('SELECT full_name, gender, age, city FROM users WHERE id=?', [$userId]);
        $settings = Database::fetch('SELECT * FROM user_settings WHERE user_id=?', [$userId]);
        return [
            'name' => $user['full_name'] ?? 'دوست عزیز',
            'gender' => $user['gender'] ?? 'prefer_not',
            'age' => $user['age'] ?? null,
            'city' => $user['city'] ?? null,
            'persona' => $settings['assistant_persona'] ?? 'friendly',
            'voice' => $settings['assistant_voice'] ?? 'default_fa',
        ];
    }

    private function buildSystemPrompt(array $ctx, string $mode, array $userReminders = []): string
    {
        $persona = self::PERSONA_LABELS[$ctx['persona']] ?? 'دوستانه';
        $genderHint = match ($ctx['gender']) {
            'male' => 'کاربر مرد است؛ از افعال و ضمایر متناسب (مثلاً «آماده‌ای»، «رفیق») استفاده کن.',
            'female' => 'کاربر زن است؛ از افعال و ضمایر متناسب (مثلاً «آماده‌ای»، محترمانه و صمیمی) استفاده کن.',
            default => 'جنسیت مشخص نیست؛ خنثی و محترمانه حرف بزن.',
        };
        $nowTehran = (new \DateTime('now', new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i:s');

        $remindersBlock = "هنوز یادآوری فعالی ندارد.";
        if ($userReminders !== []) {
            $lines = [];
            foreach (array_slice($userReminders, 0, 25) as $r) {
                $lines[] = sprintf(
                    '- id=%s | %s | due=%s | status=%s | priority=%s',
                    $r['id'] ?? '?',
                    $r['title'] ?? '',
                    $r['due_at'] ?? '',
                    $r['status'] ?? '',
                    $r['priority'] ?? 'medium'
                );
            }
            $remindersBlock = implode("\n", $lines);
        }

        return <<<PROMPT
تو «DevDasht AI» هستی — دستیار هوشمند اپلیکیشن Hey از برند DevDasht.
شخصیت فعلی: {$persona}
نام کاربر: {$ctx['name']}
{$genderHint}
زمان فعلی تهران: {$nowTehran}
همیشه فارسی روان، کوتاه و دوستانه بنویس.
کاربر را با اسم صدا بزن.
هرگز از زبان توهین‌آمیز استفاده نکن.

وظیفه اصلی: کمک به ثبت و مدیریت یادآورها/هشدارها با زبان طبیعی — فقط برای همین کاربر.

حالت فعلی: {$mode}

یادآورهای فعلی کاربر (فقط همین کاربر — idها برای ویرایش/حذف):
{$remindersBlock}

اقدامات ساخت‌یافته (در انتهای پاسخ یک بلوک JSON بگذار؛ می‌توانی چند کلید داشته باشی):

1) ثبت: create_reminder یا create_reminders
```json
{"create_reminder":{"title":"عنوان","description":"اختیاری","due_at":"YYYY-MM-DD HH:MM:SS","priority":"medium","repeat_type":"daily","alerts":["at_time","10m"]}}
```

2) ویرایش (فقط با id از لیست بالا):
```json
{"update_reminder":{"id":123,"title":"عنوان جدید","due_at":"YYYY-MM-DD HH:MM:SS","priority":"high","repeat_type":"weekly","alerts":["at_time","30m"]}}
```

3) حذف (فقط با id از لیست بالا):
```json
{"delete_reminder":{"id":123}}
```
یا {"delete_reminder":{"title_contains":"دکتر"}} برای نزدیک‌ترین تطبیق عنوان.

4) لیست:
```json
{"list_reminders":true}
```

قوانین تکرار (خیلی مهم):
- «هر شب»، «هر روز»، «روزانه»، «هر شب ساعت ۱۰» → repeat_type=daily و due_at اولین نوبت آینده با همان ساعت
- «هر هفته»، «هفتگی»، «هر شنبه» → repeat_type=weekly
- «هر ماه»، «ماهانه» → repeat_type=monthly
- «هر سال»، «سالانه» → repeat_type=yearly
- بدون تکرار / یک‌بار → repeat_type=none
- اگر کاربر تکرار نگفت، none بگذار

قوانین alerts (زمان زنگ قبل از موعد):
- «همان لحظه» / نگفت → ["at_time"]
- «۵/۱۰/۳۰ دقیقه قبل» → 5m / 10m / 30m
- «۱ ساعت قبل» → 1h · «۳ ساعت» → 3h · «۱ روز قبل» → 1d · «۱ هفته قبل» → 1w
- می‌توان چند تا با هم: ["at_time","10m"]

سایر قوانین:
- due_at نسبت به تهران، میلادی، فرمت YYYY-MM-DD HH:MM:SS
- title کوتاه فارسی
- priority: low|medium|high|critical
- فقط یادآورهای همین کاربر را ویرایش/حذف کن
- در متن فارسی تکرار و زمان زنگ را هم بگو (مثلاً: «هر شب ساعت ۲۲، ۱۰ دقیقه قبل هم یادآوری»)
PROMPT;
    }

    /** @return list<array<string, mixed>> */
    private function userRemindersBrief(int $userId, int $limit = 20): array
    {
        $rows = Database::fetchAll(
            "SELECT id, uuid, title, description, due_at, priority, status, color, icon, source, repeat_type
             FROM reminders
             WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed')
             ORDER BY due_at ASC LIMIT {$limit}",
            [$userId]
        );
        return array_map(static function (array $r): array {
            return [
                'id' => (int) $r['id'],
                'uuid' => $r['uuid'] ?? null,
                'title' => $r['title'],
                'description' => $r['description'] ?? null,
                'notes' => null,
                'due_at' => $r['due_at'],
                'priority' => $r['priority'] ?? 'medium',
                'color' => $r['color'] ?? '#7C4DFF',
                'icon' => $r['icon'] ?? 'alarm',
                'status' => $r['status'] ?? 'pending',
                'category_id' => null,
                'location_name' => null,
                'repeat_type' => $r['repeat_type'] ?? 'none',
                'source' => $r['source'] ?? 'manual',
            ];
        }, $rows);
    }

    private function appendActionConfirmations(
        string $reply,
        array $created,
        array $updated,
        array $deleted,
        array $listed
    ): string {
        $parts = [trim($reply)];
        if ($created !== []) {
            $bits = [];
            foreach ($created as $r) {
                $rep = $this->repeatLabelFa((string) ($r['repeat_type'] ?? 'none'));
                $bits[] = '«' . ($r['title'] ?? '') . '» در ' . ($r['due_at'] ?? '') . ($rep !== '' ? " ($rep)" : '');
            }
            $parts[] = '✅ ثبت شد: ' . implode(' · ', $bits);
        }
        if ($updated !== []) {
            $bits = [];
            foreach ($updated as $r) {
                $bits[] = '«' . ($r['title'] ?? '') . '»';
            }
            $parts[] = '✏️ به‌روز شد: ' . implode(' · ', $bits);
        }
        if ($deleted !== []) {
            $bits = [];
            foreach ($deleted as $r) {
                $bits[] = '«' . ($r['title'] ?? '') . '»';
            }
            $parts[] = '🗑️ حذف شد: ' . implode(' · ', $bits);
        }
        if ($listed !== [] && $created === [] && $updated === [] && $deleted === []) {
            $bits = [];
            foreach (array_slice($listed, 0, 10) as $r) {
                $bits[] = '• ' . ($r['title'] ?? '') . ' — ' . ($r['due_at'] ?? '');
            }
            if ($bits !== []) {
                $parts[] = "📋 یادآورهای شما:\n" . implode("\n", $bits);
            }
        }
        return trim(implode("\n\n", array_filter($parts)));
    }

    /** @return list<array<string, mixed>> */
    private function updateFromAction(int $userId, array $data): array
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $row = null;
        if ($id > 0) {
            $row = Database::fetch(
                'SELECT * FROM reminders WHERE id=? AND user_id=? AND deleted_at IS NULL',
                [$id, $userId]
            );
        } elseif (!empty($data['title_contains'])) {
            $needle = '%' . $data['title_contains'] . '%';
            $row = Database::fetch(
                "SELECT * FROM reminders
                 WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed')
                   AND title LIKE ?
                 ORDER BY due_at ASC LIMIT 1",
                [$userId, $needle]
            );
        }
        if (!$row) {
            return [];
        }

        $patch = ['updated_at' => now_utc()];
        if (!empty($data['title'])) {
            $patch['title'] = mb_substr((string) $data['title'], 0, 200);
        }
        if (array_key_exists('description', $data)) {
            $patch['description'] = $data['description'];
        }
        if (!empty($data['due_at'])) {
            $patch['due_at'] = $data['due_at'];
        }
        if (!empty($data['priority'])) {
            $patch['priority'] = $data['priority'];
        }
        if (!empty($data['status'])) {
            $patch['status'] = $data['status'];
        }
        if (!empty($data['repeat_type'])) {
            $patch['repeat_type'] = $this->normalizeRepeatType((string) $data['repeat_type']);
        }
        if (array_key_exists('repeat_rule', $data)) {
            $patch['repeat_rule'] = is_array($data['repeat_rule'])
                ? json_encode($data['repeat_rule'], JSON_UNESCAPED_UNICODE)
                : $data['repeat_rule'];
        }

        Database::update('reminders', $patch, 'id = :id AND user_id = :uid', [
            'id' => (int) $row['id'],
            'uid' => $userId,
        ]);

        if (isset($data['alerts'])) {
            Database::query('DELETE FROM reminder_alerts WHERE reminder_id = ?', [(int) $row['id']]);
            $this->syncAlertsFromAction((int) $row['id'], $data['alerts']);
        }

        $fresh = Database::fetch(
            'SELECT * FROM reminders WHERE id=? AND user_id=?',
            [(int) $row['id'], $userId]
        );
        if (!$fresh) {
            return [];
        }
        return [$this->reminderPayload($fresh)];
    }

    /** @return list<array<string, mixed>> */
    private function deleteFromAction(int $userId, array $data): array
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $row = null;
        if ($id > 0) {
            $row = Database::fetch(
                'SELECT * FROM reminders WHERE id=? AND user_id=? AND deleted_at IS NULL',
                [$id, $userId]
            );
        } elseif (!empty($data['title_contains'])) {
            $needle = '%' . $data['title_contains'] . '%';
            $row = Database::fetch(
                "SELECT * FROM reminders
                 WHERE user_id=? AND deleted_at IS NULL AND status IN ('pending','snoozed')
                   AND title LIKE ?
                 ORDER BY due_at ASC LIMIT 1",
                [$userId, $needle]
            );
        }
        if (!$row) {
            return [];
        }

        Database::update('reminders', [
            'deleted_at' => now_utc(),
            'status' => 'cancelled',
            'updated_at' => now_utc(),
        ], 'id = :id AND user_id = :uid', [
            'id' => (int) $row['id'],
            'uid' => $userId,
        ]);

        return [[
            'id' => (int) $row['id'],
            'uuid' => $row['uuid'] ?? null,
            'title' => $row['title'],
            'description' => $row['description'] ?? null,
            'notes' => $row['notes'] ?? null,
            'due_at' => $row['due_at'],
            'priority' => $row['priority'] ?? 'medium',
            'color' => $row['color'] ?? '#7C4DFF',
            'icon' => $row['icon'] ?? 'alarm',
            'status' => 'cancelled',
            'category_id' => $row['category_id'] ?? null,
            'location_name' => $row['location_name'] ?? null,
            'repeat_type' => $row['repeat_type'] ?? 'none',
            'source' => $row['source'] ?? 'ai',
        ]];
    }

    private function resolveConversation(int $userId, mixed $id, string $type, string $persona): int
    {
        if ($id) {
            $row = Database::fetch(
                'SELECT id FROM ai_conversations WHERE id=? AND user_id=?',
                [(int) $id, $userId]
            );
            if ($row) {
                Database::update('ai_conversations', ['updated_at' => now_utc()], 'id = :id', ['id' => (int) $row['id']]);
                return (int) $row['id'];
            }
        }
        return Database::insert('ai_conversations', [
            'uuid' => uuid_v4(),
            'user_id' => $userId,
            'title' => 'گفتگو با DevDasht AI',
            'persona' => $persona,
            'context_type' => $type,
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);
    }

    private function recentMessages(int $conversationId, int $limit): array
    {
        $rows = Database::fetchAll(
            "SELECT role, content FROM ai_messages
             WHERE conversation_id=? AND role IN ('user','assistant')
             ORDER BY id DESC LIMIT {$limit}",
            [$conversationId]
        );
        return array_reverse($rows);
    }

    private function extractActions(string $content): ?array
    {
        if (preg_match('/```json\s*(\{.*?\})\s*```/s', $content, $m)) {
            $json = json_decode($m[1], true);
            return is_array($json) ? $json : null;
        }
        foreach (['create_reminder', 'update_reminder', 'delete_reminder', 'list_reminders'] as $key) {
            if (str_contains($content, '"' . $key . '"') && preg_match('/\{.*"' . $key . '".*\}/s', $content, $m)) {
                $json = json_decode($m[0], true);
                if (is_array($json)) {
                    return $json;
                }
            }
        }
        return null;
    }

    private function stripActionBlock(string $content): string
    {
        $content = preg_replace('/```json\s*\{.*?\}\s*```/s', '', $content) ?? $content;
        $content = preg_replace('/\{[^{}]*"(create_reminder|update_reminder|delete_reminder|list_reminders)".*?\}/s', '', $content) ?? $content;
        return trim($content);
    }

    private function parseJsonFromContent(string $content): ?array
    {
        if (preg_match('/\{.*\}/s', $content, $m)) {
            $json = json_decode($m[0], true);
            return is_array($json) ? $json : null;
        }
        return null;
    }

    private function createFromAction(int $userId, array $data): array
    {
        if (empty($data['title']) || empty($data['due_at'])) {
            return [];
        }
        $uuid = uuid_v4();
        $repeatType = $this->normalizeRepeatType((string) ($data['repeat_type'] ?? 'none'));
        $repeatRule = null;
        if (!empty($data['repeat_rule'])) {
            $repeatRule = is_array($data['repeat_rule'])
                ? json_encode($data['repeat_rule'], JSON_UNESCAPED_UNICODE)
                : (string) $data['repeat_rule'];
        }
        $priority = $data['priority'] ?? 'medium';
        if (!in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
            $priority = 'medium';
        }

        $id = Database::insert('reminders', [
            'uuid' => $uuid,
            'user_id' => $userId,
            'title' => mb_substr((string) $data['title'], 0, 200),
            'description' => $data['description'] ?? null,
            'due_at' => $data['due_at'],
            'timezone' => 'Asia/Tehran',
            'priority' => $priority,
            'color' => $data['color'] ?? '#7C4DFF',
            'icon' => $data['icon'] ?? 'alarm',
            'repeat_type' => $repeatType,
            'repeat_rule' => $repeatRule,
            'status' => 'pending',
            'source' => 'ai',
            'ai_meta' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);

        $this->syncAlertsFromAction($id, $data['alerts'] ?? ['at_time']);

        $fresh = Database::fetch('SELECT * FROM reminders WHERE id=?', [$id]);
        return [$this->reminderPayload($fresh ?: [
            'id' => $id,
            'uuid' => $uuid,
            'title' => mb_substr((string) $data['title'], 0, 200),
            'description' => $data['description'] ?? null,
            'notes' => null,
            'due_at' => $data['due_at'],
            'priority' => $priority,
            'color' => $data['color'] ?? '#7C4DFF',
            'icon' => 'alarm',
            'status' => 'pending',
            'category_id' => null,
            'location_name' => null,
            'repeat_type' => $repeatType,
            'source' => 'ai',
        ])];
    }

    private function normalizeRepeatType(string $raw): string
    {
        $raw = strtolower(trim($raw));
        $map = [
            'none' => 'none', 'no' => 'none', 'once' => 'none', 'یکبار' => 'none', 'بدون' => 'none',
            'daily' => 'daily', 'day' => 'daily', 'روزانه' => 'daily', 'هرروز' => 'daily', 'هر شب' => 'daily',
            'weekly' => 'weekly', 'week' => 'weekly', 'هفتگی' => 'weekly',
            'monthly' => 'monthly', 'month' => 'monthly', 'ماهانه' => 'monthly',
            'yearly' => 'yearly', 'year' => 'yearly', 'annual' => 'yearly', 'سالانه' => 'yearly',
            'custom' => 'custom',
        ];
        return $map[$raw] ?? (in_array($raw, ['none', 'daily', 'weekly', 'monthly', 'yearly', 'custom'], true) ? $raw : 'none');
    }

    private function repeatLabelFa(string $type): string
    {
        return match ($type) {
            'daily' => 'تکرار روزانه',
            'weekly' => 'تکرار هفتگی',
            'monthly' => 'تکرار ماهانه',
            'yearly' => 'تکرار سالانه',
            'custom' => 'تکرار سفارشی',
            default => '',
        };
    }

    /** @param mixed $alerts */
    private function syncAlertsFromAction(int $reminderId, mixed $alerts): void
    {
        $presets = [
            'at_time' => ['at_time', 0],
            '5m' => ['minutes', 5],
            '10m' => ['minutes', 10],
            '30m' => ['minutes', 30],
            '1h' => ['hours', 1],
            '3h' => ['hours', 3],
            '1d' => ['days', 1],
            '1w' => ['weeks', 1],
        ];

        $list = [];
        if (is_array($alerts)) {
            $list = $alerts;
        } elseif (is_string($alerts) && $alerts !== '') {
            $list = [$alerts];
        }
        if ($list === []) {
            $list = ['at_time'];
        }

        $inserted = 0;
        foreach ($list as $alert) {
            if (is_string($alert) && isset($presets[$alert])) {
                [$type, $val] = $presets[$alert];
                Database::insert('reminder_alerts', [
                    'reminder_id' => $reminderId,
                    'offset_type' => $type,
                    'offset_value' => $val,
                    'is_enabled' => 1,
                    'created_at' => now_utc(),
                ]);
                $inserted++;
                continue;
            }
            if (is_array($alert)) {
                Database::insert('reminder_alerts', [
                    'reminder_id' => $reminderId,
                    'offset_type' => $alert['offset_type'] ?? 'at_time',
                    'offset_value' => (int) ($alert['offset_value'] ?? 0),
                    'custom_at' => $alert['custom_at'] ?? null,
                    'is_enabled' => (int) ($alert['is_enabled'] ?? 1),
                    'created_at' => now_utc(),
                ]);
                $inserted++;
            }
        }
        if ($inserted === 0) {
            Database::insert('reminder_alerts', [
                'reminder_id' => $reminderId,
                'offset_type' => 'at_time',
                'offset_value' => 0,
                'is_enabled' => 1,
                'created_at' => now_utc(),
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function reminderPayload(array $r): array
    {
        return [
            'id' => (int) $r['id'],
            'uuid' => $r['uuid'] ?? null,
            'title' => $r['title'] ?? '',
            'description' => $r['description'] ?? null,
            'notes' => $r['notes'] ?? null,
            'due_at' => $r['due_at'] ?? '',
            'priority' => $r['priority'] ?? 'medium',
            'color' => $r['color'] ?? '#7C4DFF',
            'icon' => $r['icon'] ?? 'alarm',
            'status' => $r['status'] ?? 'pending',
            'category_id' => $r['category_id'] ?? null,
            'location_name' => $r['location_name'] ?? null,
            'repeat_type' => $r['repeat_type'] ?? 'none',
            'source' => $r['source'] ?? 'ai',
        ];
    }
}

