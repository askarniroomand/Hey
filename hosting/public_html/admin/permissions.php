<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;

$pageTitle = 'مدیریت دسترسی‌ها';
$items = Database::fetchAll('SELECT * FROM permissions ORDER BY module, id');
require __DIR__ . '/includes/header.php';
?>
<div class="card card-soft table-responsive">
<table class="table mb-0">
<thead><tr><th>ماژول</th><th>نام</th><th>اسلاگ</th><th>توضیح</th></tr></thead>
<tbody>
<?php foreach ($items as $p): ?>
<tr>
<td><span class="badge text-bg-light"><?= e($p['module']) ?></span></td>
<td><?= e($p['name']) ?></td>
<td dir="ltr"><?= e($p['slug']) ?></td>
<td><?= e($p['description']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
