<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();

use Hey\Core\Database;
use Hey\Services\HealthService;

$pageTitle = 'داشبورد';

$kpi = [
    'users' => (int) Database::fetch('SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL')['c'],
    'online' => (int) Database::fetch('SELECT COUNT(*) c FROM users WHERE deleted_at IS NULL AND last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)')['c'],
    'reminders' => (int) Database::fetch('SELECT COUNT(*) c FROM reminders WHERE deleted_at IS NULL')['c'],
    'notif' => (int) Database::fetch("SELECT COUNT(*) c FROM notification_logs WHERE status='sent' AND sent_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)")['c'],
    'ads_rev_proxy' => (int) Database::fetch("SELECT COUNT(*) c FROM ad_impressions WHERE event='click' AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)")['c'],
    'ai_calls' => (int) Database::fetch('SELECT COUNT(*) c FROM ai_usage WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)')['c'],
];

$growth = Database::fetchAll(
    'SELECT DATE(created_at) d, COUNT(*) c FROM users
     WHERE deleted_at IS NULL AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 14 DAY)
     GROUP BY DATE(created_at) ORDER BY d ASC'
);

$health = (new HealthService());
$healthData = [
    'api' => $health->api(),
    'database' => $health->database(),
    'server' => $health->server(),
];

require __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['کاربران', $kpi['users'], 'bi-people', '#7C4DFF'],
    ['آنلاین', $kpi['online'], 'bi-broadcast', '#00BCD4'],
    ['هشدارها', $kpi['reminders'], 'bi-alarm', '#FF9800'],
    ['اعلان ۲۴س', $kpi['notif'], 'bi-bell', '#E91E63'],
    ['کلیک تبلیغ ۳۰ر', $kpi['ads_rev_proxy'], 'bi-cash-coin', '#4CAF50'],
    ['درخواست AI ۲۴س', $kpi['ai_calls'], 'bi-robot', '#3F51B5'],
  ];
  foreach ($cards as [$label, $val, $icon]): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <div class="card stat-card h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="stat-icon"><i class="bi <?= e($icon) ?>"></i></div>
          <div>
            <div class="text-muted small"><?= e($label) ?></div>
            <div class="fs-4 fw-bold"><?= number_format($val) ?></div>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card card-soft">
      <div class="card-body">
        <h2 class="h6 mb-3">رشد کاربران (۱۴ روز)</h2>
        <canvas id="growthChart" height="120"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card card-soft h-100">
      <div class="card-body">
        <h2 class="h6 mb-3">سلامت سیستم</h2>
        <?php foreach ($healthData as $h):
          $cls = match ($h['status'] ?? 'down') {
            'up' => 'badge-status-up',
            'degraded' => 'badge-status-degraded',
            default => 'badge-status-down',
          };
        ?>
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <span><?= e($h['service'] ?? '') ?></span>
            <span class="badge rounded-pill <?= e($cls) ?>"><?= e($h['status'] ?? '') ?>
              <?php if (isset($h['latency_ms'])): ?> · <?= (int)$h['latency_ms'] ?>ms<?php endif; ?>
            </span>
          </div>
        <?php endforeach; ?>
        <a href="ai-center.php" class="btn btn-hey btn-sm w-100 mt-3">مرکز هوش مصنوعی دشتی</a>
      </div>
    </div>
  </div>
</div>

<script>
const growthLabels = <?= json_encode(array_column($growth, 'd'), JSON_UNESCAPED_UNICODE) ?>;
const growthData = <?= json_encode(array_map('intval', array_column($growth, 'c'))) ?>;
new Chart(document.getElementById('growthChart'), {
  type: 'line',
  data: {
    labels: growthLabels,
    datasets: [{
      label: 'کاربر جدید',
      data: growthData,
      borderColor: '#7C4DFF',
      backgroundColor: 'rgba(124,77,255,.12)',
      fill: true,
      tension: 0.35
    }]
  },
  options: {
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
  }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
