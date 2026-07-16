<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;

$pageTitle = 'مدیریت هشدارها';
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 25; $offset = ($page-1)*$per;
$total = (int) Database::fetch('SELECT COUNT(*) c FROM reminders WHERE deleted_at IS NULL')['c'];
$items = Database::fetchAll(
  "SELECT r.id, r.title, r.due_at, r.status, r.priority, r.source, u.full_name
   FROM reminders r JOIN users u ON u.id=r.user_id
   WHERE r.deleted_at IS NULL ORDER BY r.id DESC LIMIT {$per} OFFSET {$offset}"
);
require __DIR__ . '/includes/header.php';
?>
<div class="card card-soft table-responsive">
<table class="table table-hover mb-0 align-middle">
<thead><tr><th>#</th><th>عنوان</th><th>کاربر</th><th>موعد</th><th>وضعیت</th><th>اولویت</th><th>منبع</th></tr></thead>
<tbody>
<?php foreach ($items as $r): ?>
<tr>
  <td><?= (int)$r['id'] ?></td>
  <td><?= e($r['title']) ?></td>
  <td><?= e($r['full_name']) ?></td>
  <td dir="ltr" class="small"><?= e($r['due_at']) ?></td>
  <td><span class="badge text-bg-light"><?= e($r['status']) ?></span></td>
  <td><?= e($r['priority']) ?></td>
  <td><?= e($r['source']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<p class="text-muted small mt-2">مجموع: <?= number_format($total) ?></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
