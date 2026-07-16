<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();

use Hey\Core\Database;
use Hey\Core\Env;
use Hey\Services\OneApiService;
use Hey\Services\HealthService;

$pageTitle = 'مرکز هوش مصنوعی (AI Control Center)';
$analysis = '';
$copy = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf($_POST['csrf'] ?? null)) {
    $ai = new OneApiService();
    $action = $_POST['action'] ?? '';
    if ($action === 'analyze') {
        $stats = [
            'users' => Database::fetch('SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL'),
            'inactive_7d' => Database::fetch('SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL AND (last_seen_at IS NULL OR last_seen_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY))'),
            'ai_errors_24h' => Database::fetch('SELECT COUNT(*) c FROM ai_usage WHERE success=0 AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)'),
            'reminders' => Database::fetch('SELECT COUNT(*) c FROM reminders WHERE deleted_at IS NULL'),
            'ads' => Database::fetch('SELECT SUM(impression_count) imp, SUM(click_count) clk FROM ads'),
        ];
        $result = $ai->chat([
            ['role' => 'system', 'content' => 'تو مشاور محصول DevDasht برای اپ Hey هستی. فارسی، بولت‌پوینت، عملی.'],
            ['role' => 'user', 'content' => 'آمار را تحلیل کن، مشکلات و پیشنهاد بده: ' . json_encode($stats, JSON_UNESCAPED_UNICODE)],
        ], Env::get('ONE_API_MODEL_ADVANCED', 'gpt-4.1-mini'), 0.4, null, (int)$_SESSION['admin_id'], 'admin_panel_analyze');
        if ($result['success']) {
            $analysis = (string)$result['content'];
        } else {
            $error = $result['error'] ?? 'خطا';
        }
    }
    if ($action === 'copy') {
        $topic = trim((string)($_POST['topic'] ?? 'یادآوری هوشمند'));
        $result = $ai->chat([
            ['role' => 'system', 'content' => 'متن اعلان پوش فارسی. فقط JSON: {"title":"","body":""}'],
            ['role' => 'user', 'content' => $topic],
        ], Env::get('ONE_API_MODEL', 'gpt-4.1-nano'), 0.7, null, (int)$_SESSION['admin_id'], 'admin_panel_copy');
        if ($result['success']) {
            $copy = $result['content'];
        } else {
            $error = $result['error'] ?? 'خطا';
        }
    }
}

$usage = Database::fetchAll(
    'SELECT DATE(created_at) d, COUNT(*) c, SUM(tokens_in+tokens_out) t
     FROM ai_usage WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)
     GROUP BY DATE(created_at) ORDER BY d'
);
$errCount = (int) Database::fetch('SELECT COUNT(*) c FROM ai_usage WHERE success=0 AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)')['c'];
$okCount = (int) Database::fetch('SELECT COUNT(*) c FROM ai_usage WHERE success=1 AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)')['c'];

require __DIR__ . '/includes/header.php';
?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="text-muted small">موفق ۲۴س</div><div class="fs-3 fw-bold text-success"><?= $okCount ?></div></div></div></div>
  <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="text-muted small">خطا ۲۴س</div><div class="fs-3 fw-bold text-danger"><?= $errCount ?></div></div></div></div>
  <div class="col-md-4"><div class="card stat-card"><div class="card-body"><div class="text-muted small">مدل پیش‌فرض</div><div class="fs-6 fw-bold" dir="ltr"><?= e(Env::get('ONE_API_MODEL','gpt-4.1-nano')) ?></div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card card-soft h-100"><div class="card-body">
      <h2 class="h6">تحلیل مدیر توسط دشتی</h2>
      <p class="small text-muted">آمار کاربران، خطاها، تبلیغات و پیشنهاد بهینه‌سازی</p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
        <input type="hidden" name="action" value="analyze">
        <button class="btn btn-hey">شروع تحلیل هوشمند</button>
      </form>
      <?php if ($analysis): ?><div class="ai-bubble mt-3"><?= e($analysis) ?></div><?php endif; ?>
    </div></div>
  </div>
  <div class="col-lg-6">
    <div class="card card-soft h-100"><div class="card-body">
      <h2 class="h6">تولید متن اعلان / تبلیغ</h2>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
        <input type="hidden" name="action" value="copy">
        <div class="mb-2"><input name="topic" class="form-control" placeholder="موضوع مثلاً: کاربران غیرفعال" required></div>
        <button class="btn btn-outline-primary">تولید با AI</button>
      </form>
      <?php if ($copy): ?><div class="ai-bubble mt-3" dir="auto"><?= e((string)$copy) ?></div><?php endif; ?>
    </div></div>
  </div>
</div>

<div class="card card-soft mt-3"><div class="card-body">
  <h2 class="h6 mb-3">مصرف One-API (۷ روز)</h2>
  <canvas id="aiChart" height="100"></canvas>
</div></div>

<script>
new Chart(document.getElementById('aiChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($usage,'d')) ?>,
    datasets: [
      { label: 'درخواست', data: <?= json_encode(array_map('intval', array_column($usage,'c'))) ?>, backgroundColor: '#7C4DFF' },
      { label: 'توکن', data: <?= json_encode(array_map('intval', array_column($usage,'t'))) ?>, backgroundColor: '#00BCD4' }
    ]
  },
  options: { scales: { y: { beginAtZero: true } } }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
