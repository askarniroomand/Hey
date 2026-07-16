<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();

use Hey\Core\Database;
use Hey\Utils\PersianDate;

$pageTitle = 'گزارش‌ها و تقویم شمسی';

$byGender = Database::fetchAll("SELECT gender, COUNT(*) c FROM users WHERE deleted_at IS NULL GROUP BY gender");
$byStatus = Database::fetchAll("SELECT status, COUNT(*) c FROM reminders WHERE deleted_at IS NULL GROUP BY status");
$topCities = Database::fetchAll("SELECT city, COUNT(*) c FROM users WHERE deleted_at IS NULL AND city IS NOT NULL GROUP BY city ORDER BY c DESC LIMIT 10");

// growth last 14 days with jalali labels
$growth = Database::fetchAll(
    "SELECT DATE(created_at) d, COUNT(*) c FROM users
     WHERE deleted_at IS NULL AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 14 DAY)
     GROUP BY DATE(created_at) ORDER BY d ASC"
);
$growthLabels = [];
$growthData = [];
foreach ($growth as $g) {
    $growthLabels[] = PersianDate::toJalali($g['d']);
    $growthData[] = (int) $g['c'];
}

// reminders by day (14d)
$remByDay = Database::fetchAll(
    "SELECT DATE(due_at) d, COUNT(*) c FROM reminders
     WHERE deleted_at IS NULL AND due_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 14 DAY)
     GROUP BY DATE(due_at) ORDER BY d ASC"
);
$remLabels = [];
$remData = [];
foreach ($remByDay as $r) {
    $remLabels[] = PersianDate::toJalali($r['d']);
    $remData[] = (int) $r['c'];
}

// AI usage
$aiDaily = Database::fetchAll(
    "SELECT DATE(created_at) d, COUNT(*) c,
            SUM(CASE WHEN success=0 THEN 1 ELSE 0 END) err
     FROM ai_usage
     WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 14 DAY)
     GROUP BY DATE(created_at) ORDER BY d ASC"
);

// simple jalali month calendar for current month
$today = new DateTime('now', new DateTimeZone('Asia/Tehran'));
$gy = (int) $today->format('Y');
$gm = (int) $today->format('n');
$gd = (int) $today->format('j');
[$jy, $jm, $jd] = PersianDate::gregorianToJalali($gy, $gm, $gd);

// days in jalali month
function jalali_month_length(int $jy, int $jm): int {
    if ($jm <= 6) return 31;
    if ($jm <= 11) return 30;
    // leap approx
    $r = $jy % 33;
    $leap = in_array($r, [1,5,9,13,17,22,26,30], true);
    return $leap ? 30 : 29;
}

function jalali_to_gregorian_admin(int $jy, int $jm, int $jd): array {
    // reuse inverse via iterative search on PersianDate is hard; use algorithm
    $jy2 = $jy + 1595;
    $days = -355668 + 365 * $jy2 + intdiv($jy2, 33) * 8 + intdiv(($jy2 % 33) + 3, 4) + $jd +
        ($jm < 7 ? ($jm - 1) * 31 : ($jm - 7) * 30 + 186);
    $gy = 400 * intdiv($days, 146097);
    $days %= 146097;
    if ($days > 36524) {
        $gy += 100 * intdiv(--$days, 36524);
        $days %= 36524;
        if ($days >= 365) $days++;
    }
    $gy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $gy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    $gd = $days + 1;
    $salA = [0,31,(($gy%4==0 && $gy%100!=0)||$gy%400==0)?29:28,31,30,31,30,31,31,30,31,30,31];
    $gm = 0;
    $v = $gd;
    while ($gm < 12 && $v > $salA[$gm + 1]) {
        $gm++;
        $v -= $salA[$gm];
    }
    return [$gy, $gm + 1, $v];
}

$daysInMonth = jalali_month_length($jy, $jm);
[$fgY, $fgM, $fgD] = jalali_to_gregorian_admin($jy, $jm, 1);
$firstTs = gmmktime(0, 0, 0, $fgM, $fgD, $fgY);
// weekday: convert PHP (0=Sun) to Sat-first index
$w = (int) gmdate('w', $firstTs); // 0 Sun
$satFirst = ($w + 1) % 7; // Sat=0

$monthReminders = Database::fetchAll(
    "SELECT DATE(due_at) d, COUNT(*) c FROM reminders
     WHERE deleted_at IS NULL AND due_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 40 DAY)
     GROUP BY DATE(due_at)"
);
$remMap = [];
foreach ($monthReminders as $mr) {
    $remMap[$mr['d']] = (int) $mr['c'];
}

$jalaliMonths = ['','فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];

require __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card card-soft"><div class="card-body">
    <h2 class="h6">کاربران بر اساس جنسیت</h2>
    <ul class="list-group list-group-flush">
      <?php foreach ($byGender as $r): ?>
        <li class="list-group-item d-flex justify-content-between">
          <span><?= e(match($r['gender']){'male'=>'مرد','female'=>'زن',default=>'نامشخص'}) ?></span>
          <strong><?= (int)$r['c'] ?></strong>
        </li>
      <?php endforeach; ?>
    </ul>
  </div></div></div>
  <div class="col-md-4"><div class="card card-soft"><div class="card-body">
    <h2 class="h6">وضعیت هشدارها</h2>
    <ul class="list-group list-group-flush">
      <?php foreach ($byStatus as $r): ?>
        <li class="list-group-item d-flex justify-content-between"><span><?= e($r['status']) ?></span><strong><?= (int)$r['c'] ?></strong></li>
      <?php endforeach; ?>
    </ul>
  </div></div></div>
  <div class="col-md-4"><div class="card card-soft"><div class="card-body">
    <h2 class="h6">شهرهای برتر</h2>
    <ul class="list-group list-group-flush">
      <?php foreach ($topCities as $r): ?>
        <li class="list-group-item d-flex justify-content-between"><span><?= e($r['city']) ?></span><strong><?= (int)$r['c'] ?></strong></li>
      <?php endforeach; ?>
      <?php if (!$topCities): ?><li class="list-group-item text-muted">داده‌ای نیست</li><?php endif; ?>
    </ul>
  </div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="card card-soft"><div class="card-body">
      <h2 class="h6 mb-3">رشد کاربران (برچسب شمسی)</h2>
      <canvas id="growthJalali" height="140"></canvas>
    </div></div>
  </div>
  <div class="col-lg-6">
    <div class="card card-soft"><div class="card-body">
      <h2 class="h6 mb-3">هشدارها به تفکیک روز (شمسی)</h2>
      <canvas id="remJalali" height="140"></canvas>
    </div></div>
  </div>
</div>

<div class="card card-soft mb-3"><div class="card-body">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h6 mb-0">تقویم شمسی <?= e($jalaliMonths[$jm] . ' ' . $jy) ?></h2>
    <span class="badge text-bg-primary">امروز: <?= e(PersianDate::toJalali($today->format('Y-m-d'))) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-bordered text-center align-middle mb-0" style="table-layout:fixed">
      <thead class="table-light">
        <tr>
          <?php foreach (['ش','ی','د','س','چ','پ','ج'] as $wd): ?>
            <th><?= $wd ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
      <?php
        $cells = [];
        for ($i = 0; $i < $satFirst; $i++) $cells[] = null;
        for ($d = 1; $d <= $daysInMonth; $d++) $cells[] = $d;
        while (count($cells) % 7 !== 0) $cells[] = null;
        $chunks = array_chunk($cells, 7);
        foreach ($chunks as $row):
      ?>
        <tr>
          <?php foreach ($row as $d):
            if ($d === null) { echo '<td class="bg-light">&nbsp;</td>'; continue; }
            [$cy, $cm, $cd] = jalali_to_gregorian_admin($jy, $jm, $d);
            $gKey = sprintf('%04d-%02d-%02d', $cy, $cm, $cd);
            $count = $remMap[$gKey] ?? 0;
            $isToday = ($d === $jd);
          ?>
            <td class="<?= $isToday ? 'table-primary' : '' ?>">
              <div class="fw-bold"><?= $d ?></div>
              <?php if ($count > 0): ?>
                <span class="badge rounded-pill text-bg-warning"><?= $count ?> هشدار</span>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div></div>

<div class="card card-soft"><div class="card-body">
  <h2 class="h6 mb-3">مصرف AI (۱۴ روز)</h2>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead><tr><th>تاریخ شمسی</th><th>درخواست</th><th>خطا</th></tr></thead>
      <tbody>
      <?php foreach ($aiDaily as $a): ?>
        <tr>
          <td><?= e(PersianDate::toJalali($a['d'])) ?></td>
          <td><?= (int)$a['c'] ?></td>
          <td class="<?= (int)$a['err']>0?'text-danger':'' ?>"><?= (int)$a['err'] ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$aiDaily): ?><tr><td colspan="3" class="text-muted text-center">داده‌ای نیست</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div></div>

<script>
new Chart(document.getElementById('growthJalali'), {
  type: 'line',
  data: {
    labels: <?= json_encode($growthLabels, JSON_UNESCAPED_UNICODE) ?>,
    datasets: [{
      label: 'کاربر جدید',
      data: <?= json_encode($growthData) ?>,
      borderColor: '#7C4DFF',
      backgroundColor: 'rgba(124,77,255,.12)',
      fill: true,
      tension: 0.35
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
new Chart(document.getElementById('remJalali'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($remLabels, JSON_UNESCAPED_UNICODE) ?>,
    datasets: [{
      label: 'هشدار',
      data: <?= json_encode($remData) ?>,
      backgroundColor: '#00BCD4'
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
