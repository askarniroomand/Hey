<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;

$pageTitle = 'مدیریت فایل‌ها';
$items = Database::fetchAll('SELECT f.*, u.full_name FROM files f LEFT JOIN users u ON u.id=f.user_id ORDER BY f.id DESC LIMIT 100');
require __DIR__ . '/includes/header.php';
?>
<div class="card card-soft table-responsive">
<table class="table mb-0">
<thead><tr><th>#</th><th>نام</th><th>کاربر</th><th>MIME</th><th>حجم</th><th>مسیر</th><th>زمان</th></tr></thead>
<tbody>
<?php foreach ($items as $f): ?>
<tr>
<td><?= (int)$f['id'] ?></td>
<td><?= e($f['original_name']) ?></td>
<td><?= e($f['full_name'] ?? '—') ?></td>
<td dir="ltr"><?= e($f['mime']) ?></td>
<td><?= number_format((int)$f['size_bytes']) ?></td>
<td class="small" dir="ltr"><?= e($f['disk_path']) ?></td>
<td dir="ltr" class="small"><?= e($f['created_at']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
