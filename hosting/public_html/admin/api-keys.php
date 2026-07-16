<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;
use Hey\Core\Env;

$pageTitle = 'مدیریت API';
$items = Database::fetchAll('SELECT id, name, service, is_active, last_used_at, created_at FROM api_keys ORDER BY id DESC');
require __DIR__ . '/includes/header.php';
?>
<div class="alert alert-info">کلیدهای حساس (One-API، FCM) در فایل <code>backend/config/.env</code> نگهداری می‌شوند و هرگز به کلاینت ارسال نمی‌گردند.</div>
<div class="card card-soft mb-3"><div class="card-body">
  <h2 class="h6">وضعیت env</h2>
  <ul class="mb-0">
    <li>One-API Token: <?= Env::get('ONE_API_TOKEN') ? '✅ تنظیم شده' : '❌ خالی' ?></li>
    <li>FCM Server Key: <?= Env::get('FCM_SERVER_KEY') ? '✅ تنظیم شده' : '❌ خالی' ?></li>
    <li>JWT Secret: <?= Env::get('JWT_SECRET') ? '✅ تنظیم شده' : '❌ خالی' ?></li>
    <li>Endpoint AI: <code dir="ltr"><?= e(Env::get('ONE_API_URL','')) ?></code></li>
  </ul>
</div></div>
<div class="card card-soft table-responsive"><table class="table mb-0">
<thead><tr><th>نام</th><th>سرویس</th><th>فعال</th><th>آخرین استفاده</th></tr></thead>
<tbody>
<?php foreach ($items as $k): ?>
<tr><td><?= e($k['name']) ?></td><td><?= e($k['service']) ?></td><td><?= (int)$k['is_active']?'بله':'خیر' ?></td><td dir="ltr"><?= e($k['last_used_at']??'—') ?></td></tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="4" class="text-center text-muted">کلیدی در دیتابیس ثبت نشده (از .env استفاده می‌شود)</td></tr><?php endif; ?>
</tbody></table></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
