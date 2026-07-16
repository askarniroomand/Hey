<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;

$pageTitle = 'مدیریت نقش‌ها';
$roles = Database::fetchAll('SELECT r.*, (SELECT COUNT(*) FROM admin_users a WHERE a.role_id=r.id) AS admins_count FROM roles r');
require __DIR__ . '/includes/header.php';
?>
<div class="card card-soft table-responsive">
<table class="table mb-0">
<thead><tr><th>نام</th><th>اسلاگ</th><th>توضیح</th><th>سیستمی</th><th>مدیران</th></tr></thead>
<tbody>
<?php foreach ($roles as $r): ?>
<tr>
<td><?= e($r['name']) ?></td>
<td dir="ltr"><?= e($r['slug']) ?></td>
<td><?= e($r['description']) ?></td>
<td><?= (int)$r['is_system']?'بله':'خیر' ?></td>
<td><?= (int)$r['admins_count'] ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
