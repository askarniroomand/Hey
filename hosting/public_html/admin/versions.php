<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;
use function Hey\Core\now_utc;

$pageTitle = 'مدیریت نسخه برنامه';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf($_POST['csrf'] ?? null)) {
    Database::insert('app_versions', [
        'platform' => 'android',
        'version_name' => $_POST['version_name'],
        'version_code' => (int)$_POST['version_code'],
        'force_update' => isset($_POST['force_update']) ? 1 : 0,
        'min_supported_code' => (int)$_POST['min_supported_code'],
        'changelog' => $_POST['changelog'] ?? null,
        'download_url' => $_POST['download_url'] ?? null,
        'is_active' => 1,
        'released_at' => now_utc(),
        'created_at' => now_utc(),
    ]);
    header('Location: versions.php');
    exit;
}
$items = Database::fetchAll('SELECT * FROM app_versions ORDER BY version_code DESC');
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
<div class="col-md-4"><div class="card card-soft"><div class="card-body">
<form method="post">
<input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
<div class="mb-2"><label class="form-label">نام نسخه</label><input name="version_name" class="form-control" required placeholder="1.0.1"></div>
<div class="mb-2"><label class="form-label">کد نسخه</label><input type="number" name="version_code" class="form-control" required></div>
<div class="mb-2"><label class="form-label">حداقل پشتیبانی</label><input type="number" name="min_supported_code" class="form-control" value="1"></div>
<div class="mb-2"><label class="form-label">تغییرات</label><textarea name="changelog" class="form-control"></textarea></div>
<div class="mb-2"><label class="form-label">لینک دانلود</label><input name="download_url" class="form-control" dir="ltr"></div>
<div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="force_update" id="fu"><label for="fu" class="form-check-label">اجباری</label></div>
<button class="btn btn-hey w-100">ثبت نسخه</button>
</form>
</div></div></div>
<div class="col-md-8"><div class="card card-soft table-responsive"><table class="table mb-0">
<thead><tr><th>نسخه</th><th>کد</th><th>اجباری</th><th>تاریخ</th></tr></thead>
<tbody>
<?php foreach ($items as $v): ?>
<tr>
<td><?= e($v['version_name']) ?></td>
<td><?= (int)$v['version_code'] ?></td>
<td><?= (int)$v['force_update'] ? 'بله' : 'خیر' ?></td>
<td class="small" dir="ltr"><?= e($v['released_at']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
