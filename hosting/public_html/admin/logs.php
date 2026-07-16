<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;

$pageTitle = 'مدیریت لاگ';
$items = Database::fetchAll('SELECT * FROM activity_logs ORDER BY id DESC LIMIT 100');
require __DIR__ . '/includes/header.php';
?>
<div class="card card-soft table-responsive">
<table class="table table-sm mb-0">
<thead><tr><th>#</th><th>نوع</th><th>شناسه</th><th>عمل</th><th>ماژول</th><th>توضیح</th><th>IP</th><th>زمان</th></tr></thead>
<tbody>
<?php foreach ($items as $l): ?>
<tr>
<td><?= (int)$l['id'] ?></td>
<td><?= e($l['actor_type']) ?></td>
<td><?= e((string)$l['actor_id']) ?></td>
<td><?= e($l['action']) ?></td>
<td><?= e($l['module']) ?></td>
<td><?= e($l['description']) ?></td>
<td dir="ltr"><?= e($l['ip_address']) ?></td>
<td dir="ltr" class="small"><?= e($l['created_at']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
