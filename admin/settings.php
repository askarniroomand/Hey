<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;

$pageTitle = 'مدیریت تنظیمات';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf($_POST['csrf'] ?? null)) {
    foreach ($_POST['settings'] ?? [] as $key => $value) {
        Database::update('settings', ['value' => (string)$value], 'key_name = :k', ['k' => $key]);
    }
    $ok = 'ذخیره شد';
}
$items = Database::fetchAll('SELECT * FROM settings ORDER BY group_name, key_name');
require __DIR__ . '/includes/header.php';
?>
<?php if (!empty($ok)): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<form method="post" class="card card-soft"><div class="card-body">
  <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
  <div class="row g-3">
  <?php foreach ($items as $s): ?>
    <div class="col-md-6">
      <label class="form-label"><?= e($s['key_name']) ?> <span class="badge text-bg-light"><?= e($s['group_name']) ?></span></label>
      <input class="form-control" name="settings[<?= e($s['key_name']) ?>]" value="<?= e($s['value']) ?>" dir="auto">
    </div>
  <?php endforeach; ?>
  </div>
  <button class="btn btn-hey mt-3">ذخیره تنظیمات</button>
</div></form>
<?php require __DIR__ . '/includes/footer.php'; ?>
