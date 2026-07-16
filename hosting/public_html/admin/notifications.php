<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;
use Hey\Core\Env;
use Hey\Services\FcmService;
use function Hey\Core\now_utc;

$pageTitle = 'مدیریت اعلان';
$msg = '';
$msgType = 'success';

$deviceCount = (int) Database::fetch(
    "SELECT COUNT(*) c FROM user_devices WHERE is_active=1 AND fcm_token IS NOT NULL AND fcm_token <> ''"
)['c'];
$fcmConfigured = Env::get('FCM_SERVER_KEY', '') !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf($_POST['csrf'] ?? null)) {
    $title = trim((string)$_POST['title']);
    $body = trim((string)$_POST['body']);
    $sendNow = isset($_POST['send_now']);
    $scheduled = $_POST['scheduled_at'] ?? null;
    $id = Database::insert('notifications', [
        'title' => $title,
        'body' => $body,
        'target_type' => 'all',
        'status' => $sendNow ? 'sending' : ($scheduled ? 'scheduled' : 'draft'),
        'scheduled_at' => $scheduled ?: null,
        'created_by' => (int)$_SESSION['admin_id'],
        'created_at' => now_utc(),
        'updated_at' => now_utc(),
    ]);
    if ($sendNow) {
        $fcmOk = false;
        $fcmError = null;
        $tokens = Database::fetchAll(
            "SELECT fcm_token, user_id, device_id FROM user_devices
             WHERE is_active=1 AND fcm_token IS NOT NULL AND fcm_token <> ''"
        );
        $list = array_values(array_filter(array_column($tokens, 'fcm_token')));

        if ($fcmConfigured && $list !== []) {
            $fcm = new FcmService();
            $result = $fcm->sendToTokens($list, $title, $body, [
                'notification_id' => (string)$id,
                'type' => 'admin',
            ]);
            $fcmOk = !empty($result['success']);
            $fcmError = $result['error'] ?? null;
            foreach ($tokens as $t) {
                Database::insert('notification_logs', [
                    'notification_id' => $id,
                    'user_id' => $t['user_id'],
                    'device_id' => $t['device_id'],
                    'fcm_token' => $t['fcm_token'],
                    'status' => $fcmOk ? 'sent' : 'failed',
                    'error_message' => $fcmError,
                    'sent_at' => now_utc(),
                    'created_at' => now_utc(),
                ]);
            }
        }

        // همیشه sent تا اپ از /v1/user/broadcasts ببیند (fallback بدون FCM)
        Database::update('notifications', [
            'status' => 'sent',
            'sent_at' => now_utc(),
            'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $id]);

        if ($fcmOk) {
            $msg = 'اعلان ارسال شد (FCM: ' . count($list) . ' دستگاه) + نمایش داخل اپ.';
        } elseif (!$fcmConfigured) {
            $msg = 'اعلان برای نمایش داخل اپ ثبت شد. FCM_SERVER_KEY در .env خالی است — پوش فوری فقط با کلید FCM کار می‌کند.';
            $msgType = 'warning';
        } elseif ($list === []) {
            $msg = 'اعلان برای نمایش داخل اپ ثبت شد. هنوز هیچ دستگاهی توکن FCM ثبت نکرده.';
            $msgType = 'warning';
        } else {
            $msg = 'اعلان برای اپ ثبت شد. FCM خطا داد: ' . ($fcmError ?: 'نامشخص');
            $msgType = 'warning';
        }
    } else {
        $msg = 'اعلان ذخیره شد.';
    }
}

$items = Database::fetchAll('SELECT * FROM notifications ORDER BY id DESC LIMIT 50');
require __DIR__ . '/includes/header.php';
?>
<?php if ($msg): ?><div class="alert alert-<?= e($msgType) ?>"><?= e($msg) ?></div><?php endif; ?>

<div class="alert alert-info small">
  <div><strong>وضعیت پوش:</strong>
    FCM: <?= $fcmConfigured ? '✅ پیکربندی شده' : '❌ کلید خالی (FCM_SERVER_KEY)' ?>
    · دستگاه‌های آنلاین با توکن: <strong><?= $deviceCount ?></strong>
  </div>
  <div class="mt-1">حتی بدون FCM، اعلان «ارسال فوری» در اپ (صفحه خانه / نوتیف محلی) با باز شدن برنامه نمایش داده می‌شود.</div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card card-soft"><div class="card-body">
      <h2 class="h6 mb-3">اعلان جدید</h2>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
        <div class="mb-2"><label class="form-label">عنوان</label><input name="title" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">متن</label><textarea name="body" class="form-control" rows="3" required></textarea></div>
        <div class="mb-2"><label class="form-label">زمان‌بندی (UTC اختیاری)</label><input type="datetime-local" name="scheduled_at" class="form-control"></div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="send_now" id="sn" checked><label for="sn" class="form-check-label">ارسال فوری (اپ + FCM در صورت وجود)</label></div>
        <button class="btn btn-hey w-100">ثبت / ارسال</button>
      </form>
      <a class="btn btn-outline-secondary btn-sm w-100 mt-2" href="ai-center.php">تولید متن با DevDasht AI</a>
    </div></div>
  </div>
  <div class="col-lg-7">
    <div class="card card-soft table-responsive">
      <table class="table mb-0"><thead><tr><th>عنوان</th><th>وضعیت</th><th>زمان</th></tr></thead>
      <tbody>
      <?php foreach ($items as $n): ?>
        <tr>
          <td><div class="fw-semibold"><?= e($n['title']) ?></div><div class="small text-muted"><?= e(mb_substr((string)$n['body'],0,80)) ?></div></td>
          <td><?= e($n['status']) ?></td>
          <td class="small" dir="ltr"><?= e($n['sent_at'] ?? $n['scheduled_at'] ?? $n['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
