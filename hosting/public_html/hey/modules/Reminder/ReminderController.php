<?php
declare(strict_types=1);

namespace Hey\Modules\Reminder;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Core\Validator;
use Hey\Services\FileService;
use function Hey\Core\now_utc;
use function Hey\Core\uuid_v4;

final class ReminderController
{
    public function index(Request $request): void
    {
        $userId = (int) $request->userId();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));
        $offset = ($page - 1) * $perPage;

        $status = $request->query('status');
        $from = $request->query('from');
        $to = $request->query('to');
        $q = $request->query('q');

        $where = ['user_id = :uid', 'deleted_at IS NULL'];
        $params = ['uid' => $userId];

        if ($status) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        if ($from) {
            $where[] = 'due_at >= :from';
            $params['from'] = $from;
        }
        if ($to) {
            $where[] = 'due_at <= :to';
            $params['to'] = $to;
        }
        if ($q) {
            $where[] = '(title LIKE :q OR description LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) Database::fetch("SELECT COUNT(*) AS c FROM reminders WHERE {$whereSql}", $params)['c'];
        $items = Database::fetchAll(
            "SELECT * FROM reminders WHERE {$whereSql} ORDER BY due_at ASC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        foreach ($items as &$item) {
            $item = $this->hydrate($item);
        }

        Response::paginated($items, $page, $perPage, $total);
    }

    public function show(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $row = Database::fetch(
            'SELECT * FROM reminders WHERE id=? AND user_id=? AND deleted_at IS NULL',
            [$id, $userId]
        );
        if (!$row) {
            Response::error('هشدار یافت نشد', 404);
        }
        Response::success($this->hydrate($row));
    }

    public function store(Request $request): void
    {
        $userId = (int) $request->userId();
        $v = Validator::make($request->all())->validate([
            'title' => 'required|min:1|max:200',
            'description' => 'max:5000',
            'notes' => 'max:5000',
            'due_at' => 'required|date',
            'priority' => 'in:low,medium,high,critical',
            'color' => 'max:20',
            'icon' => 'max:50',
            'location_name' => 'max:200',
            'repeat_type' => 'in:none,daily,weekly,monthly,yearly,custom',
            'source' => 'in:manual,ai,import',
        ]);
        $v->abortIfFailed();
        $data = $v->validated();

        $dueAt = $this->normalizeDate((string) $data['due_at']);
        $uuid = uuid_v4();

        $id = Database::insert('reminders', [
            'uuid' => $uuid,
            'user_id' => $userId,
            'category_id' => $request->input('category_id') ? (int) $request->input('category_id') : null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
            'due_at' => $dueAt,
            'timezone' => $request->input('timezone') ?: 'Asia/Tehran',
            'priority' => $data['priority'] ?? 'medium',
            'color' => $data['color'] ?? '#7C4DFF',
            'icon' => $data['icon'] ?? 'alarm',
            'location_name' => $data['location_name'] ?? null,
            'location_lat' => $request->input('location_lat'),
            'location_lng' => $request->input('location_lng'),
            'repeat_type' => $data['repeat_type'] ?? 'none',
            'repeat_rule' => $request->input('repeat_rule') ? json_encode($request->input('repeat_rule'), JSON_UNESCAPED_UNICODE) : null,
            'status' => 'pending',
            'source' => $data['source'] ?? 'manual',
            'ai_meta' => $request->input('ai_meta') ? json_encode($request->input('ai_meta'), JSON_UNESCAPED_UNICODE) : null,
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);

        $this->syncAlerts($id, $request->input('alerts'));

        $row = Database::fetch('SELECT * FROM reminders WHERE id=?', [$id]);
        Response::success($this->hydrate($row), 'هشدار ثبت شد', 201);
    }

    public function update(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $row = Database::fetch(
            'SELECT id FROM reminders WHERE id=? AND user_id=? AND deleted_at IS NULL',
            [$id, $userId]
        );
        if (!$row) {
            Response::error('هشدار یافت نشد', 404);
        }

        $fields = [
            'title', 'description', 'notes', 'priority', 'color', 'icon',
            'location_name', 'location_lat', 'location_lng', 'repeat_type',
            'category_id', 'timezone', 'status',
        ];
        $update = ['updated_at' => now_utc()];
        foreach ($fields as $f) {
            if ($request->input($f) !== null) {
                $update[$f] = $request->input($f);
            }
        }
        if ($request->input('due_at')) {
            $update['due_at'] = $this->normalizeDate((string) $request->input('due_at'));
        }
        if ($request->input('repeat_rule') !== null) {
            $update['repeat_rule'] = json_encode($request->input('repeat_rule'), JSON_UNESCAPED_UNICODE);
        }

        Database::update('reminders', $update, 'id = :id', ['id' => $id]);

        if ($request->input('alerts') !== null) {
            Database::query('DELETE FROM reminder_alerts WHERE reminder_id = ?', [$id]);
            $this->syncAlerts($id, $request->input('alerts'));
        }

        $fresh = Database::fetch('SELECT * FROM reminders WHERE id=?', [$id]);
        Response::success($this->hydrate($fresh), 'هشدار به‌روز شد');
    }

    public function destroy(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $n = Database::update('reminders', [
            'deleted_at' => now_utc(),
            'updated_at' => now_utc(),
        ], 'id = :id AND user_id = :uid AND deleted_at IS NULL', ['id' => $id, 'uid' => $userId]);
        if (!$n) {
            Response::error('هشدار یافت نشد', 404);
        }
        Response::success(null, 'هشدار حذف شد');
    }

    public function action(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $v = Validator::make($request->all())->validate([
            'action' => 'required|in:done,snooze,missed,dismiss',
            'snooze_minutes' => 'integer|min:1|max:10080',
        ]);
        $v->abortIfFailed();
        $action = (string) $request->input('action');

        $row = Database::fetch(
            'SELECT * FROM reminders WHERE id=? AND user_id=? AND deleted_at IS NULL',
            [$id, $userId]
        );
        if (!$row) {
            Response::error('هشدار یافت نشد', 404);
        }

        $update = ['updated_at' => now_utc()];
        $snoozeMin = (int) ($request->input('snooze_minutes') ?? 10);

        switch ($action) {
            case 'done':
                $repeat = (string) ($row['repeat_type'] ?? 'none');
                if ($repeat !== '' && $repeat !== 'none') {
                    // هشدار تکراری: نوبت بعد را زمان‌بندی کن، وضعیت pending بماند
                    $update['due_at'] = $this->nextDueAt((string) $row['due_at'], $repeat);
                    $update['status'] = 'pending';
                    $update['completed_at'] = null;
                    $update['snooze_until'] = null;
                } else {
                    $update['status'] = 'done';
                    $update['completed_at'] = now_utc();
                    $update['snooze_until'] = null;
                }
                break;
            case 'snooze':
                $update['status'] = 'snoozed';
                $update['snooze_until'] = gmdate('Y-m-d H:i:s', time() + $snoozeMin * 60);
                break;
            case 'missed':
                $update['status'] = 'missed';
                break;
            case 'dismiss':
                $update['status'] = 'pending';
                break;
        }

        Database::update('reminders', $update, 'id = :id', ['id' => $id]);
        Database::insert('reminder_completions', [
            'reminder_id' => $id,
            'user_id' => $userId,
            'action' => $action,
            'action_at' => now_utc(),
            'snooze_minutes' => $action === 'snooze' ? $snoozeMin : null,
            'meta' => null,
        ]);

        $fresh = Database::fetch('SELECT * FROM reminders WHERE id=?', [$id]);
        Response::success($this->hydrate($fresh), 'عملیات ثبت شد');
    }

    private function nextDueAt(string $dueAt, string $repeat): string
    {
        $tz = new \DateTimeZone('Asia/Tehran');
        try {
            $dt = new \DateTime(str_replace('T', ' ', substr($dueAt, 0, 19)), $tz);
        } catch (\Throwable) {
            $dt = new \DateTime('now', $tz);
        }
        $now = new \DateTime('now', $tz);
        $modifier = match ($repeat) {
            'weekly' => '+1 week',
            'monthly' => '+1 month',
            'yearly' => '+1 year',
            default => '+1 day', // daily / custom
        };
        // حداقل یک پله جلو؛ اگر هنوز گذشته بود تا آینده پیش برو
        $guard = 0;
        do {
            $dt->modify($modifier);
            $guard++;
        } while ($dt <= $now && $guard < 400);

        return $dt->format('Y-m-d H:i:s');
    }

    public function today(Request $request): void
    {
        $userId = (int) $request->userId();
        $today = gmdate('Y-m-d');
        $items = Database::fetchAll(
            "SELECT * FROM reminders
             WHERE user_id=? AND deleted_at IS NULL AND DATE(due_at)=?
               AND status IN ('pending','snoozed','done','missed')
             ORDER BY due_at ASC",
            [$userId, $today]
        );
        $items = array_map(fn($r) => $this->hydrate($r), $items);
        Response::success($items);
    }

    public function attach(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $row = Database::fetch(
            'SELECT id FROM reminders WHERE id=? AND user_id=? AND deleted_at IS NULL',
            [$id, $userId]
        );
        if (!$row) {
            Response::error('هشدار یافت نشد', 404);
        }
        $file = $request->file('file');
        if (!$file) {
            Response::error('فایل ارسال نشده', 422);
        }
        $service = new FileService();
        $result = $service->storeUpload($file, $userId, 'reminders');
        if (!$result['success']) {
            Response::error($result['error'] ?? 'خطا', 400);
        }
        $type = str_starts_with($result['file']['mime'], 'image/') ? 'image' : 'file';
        $aid = Database::insert('reminder_attachments', [
            'reminder_id' => $id,
            'file_id' => $result['file']['id'],
            'type' => $type,
            'path' => $result['file']['path'],
            'original_name' => $file['name'] ?? null,
            'mime' => $result['file']['mime'],
            'size_bytes' => $result['file']['size'],
            'created_at' => now_utc(),
        ]);
        Response::success(['attachment_id' => $aid] + $result['file'], 'فایل پیوست شد', 201);
    }

    private function syncAlerts(int $reminderId, mixed $alerts): void
    {
        if (!is_array($alerts) || $alerts === []) {
            // default: at time
            Database::insert('reminder_alerts', [
                'reminder_id' => $reminderId,
                'offset_type' => 'at_time',
                'offset_value' => 0,
                'is_enabled' => 1,
                'created_at' => now_utc(),
            ]);
            return;
        }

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

        foreach ($alerts as $alert) {
            if (is_string($alert) && isset($presets[$alert])) {
                [$type, $val] = $presets[$alert];
                Database::insert('reminder_alerts', [
                    'reminder_id' => $reminderId,
                    'offset_type' => $type,
                    'offset_value' => $val,
                    'is_enabled' => 1,
                    'created_at' => now_utc(),
                ]);
                continue;
            }
            if (is_array($alert)) {
                Database::insert('reminder_alerts', [
                    'reminder_id' => $reminderId,
                    'offset_type' => $alert['offset_type'] ?? 'custom',
                    'offset_value' => (int) ($alert['offset_value'] ?? 0),
                    'custom_at' => $alert['custom_at'] ?? null,
                    'is_enabled' => (int) ($alert['is_enabled'] ?? 1),
                    'created_at' => now_utc(),
                ]);
            }
        }
    }

    private function hydrate(array $row): array
    {
        $id = (int) $row['id'];
        $row['id'] = $id;
        $row['alerts'] = Database::fetchAll('SELECT * FROM reminder_alerts WHERE reminder_id=?', [$id]);
        $row['attachments'] = Database::fetchAll('SELECT * FROM reminder_attachments WHERE reminder_id=?', [$id]);
        if (isset($row['repeat_rule']) && is_string($row['repeat_rule'])) {
            $row['repeat_rule'] = json_decode($row['repeat_rule'], true);
        }
        if (isset($row['ai_meta']) && is_string($row['ai_meta'])) {
            $row['ai_meta'] = json_decode($row['ai_meta'], true);
        }
        return $row;
    }

    private function normalizeDate(string $value): string
    {
        $value = str_replace('T', ' ', $value);
        $value = preg_replace('/\.\d+Z?$/', '', $value) ?? $value;
        $value = rtrim($value, 'Z');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
            return $value . ':00';
        }
        return $value;
    }
}
