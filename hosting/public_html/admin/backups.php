<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;
use Hey\Core\Env;
use function Hey\Core\now_utc;

$pageTitle = 'مدیریت بکاپ';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf($_POST['csrf'] ?? null)) {
    $host = Env::get('DB_HOST', 'localhost');
    $name = Env::get('DB_NAME', 'hey_db');
    $user = Env::get('DB_USER', 'root');
    $pass = Env::get('DB_PASS', '');
    $dir = BACKEND_ROOT . '/storage/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = 'hey_manual_' . gmdate('Ymd_His') . '.sql.gz';
    $path = $dir . '/' . $filename;
    $cmd = sprintf(
        'mysqldump -h%s -u%s -p%s %s 2>/dev/null | gzip > %s',
        $host, $user, $pass, $name, escapeshellarg($path)
    );
    exec($cmd, $out, $code);
    $status = ($code === 0 && is_file($path)) ? 'success' : 'failed';
    Database::insert('backups', [
        'filename' => $filename,
        'path' => $path,
        'size_bytes' => is_file($path) ? filesize($path) : 0,
        'type' => 'manual',
        'status' => $status,
        'created_by' => (int)$_SESSION['admin_id'],
        'created_at' => now_utc(),
    ]);
    $msg = $status === 'success' ? 'بکاپ با موفقیت ساخته شد.' : 'ساخت بکاپ ناموفق بود (mysqldump را بررسی کنید).';
}

$items = Database::fetchAll('SELECT * FROM backups ORDER BY id DESC LIMIT 50');
require __DIR__ . '/includes/header.php';
?>
<?php if ($msg): ?><div class="alert alert-info"><?= e($msg) ?></div><?php endif; ?>
<form method="post" class="mb-3">
  <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
  <button class="btn btn-hey" data-confirm="بکاپ دستی گرفته شود؟">بکاپ دستی الان</button>
</form>
<div class="alert alert-secondary">بکاپ خودکار روزانه از طریق <code>backend/cron/backup.php</code> اجرا می‌شود.</div>
<div class="card card-soft table-responsive">
<table class="table mb-0">
<thead><tr><th>فایل</th><th>حجم</th><th>نوع</th><th>وضعیت</th><th>زمان</th></tr></thead>
<tbody>
<?php foreach ($items as $b): ?>
<tr>
<td><?= e($b['filename']) ?></td>
<td><?= number_format((int)$b['size_bytes']) ?> B</td>
<td><?= e($b['type']) ?></td>
<td><?= e($b['status']) ?></td>
<td dir="ltr"><?= e($b['created_at']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="5" class="text-center text-muted">هنوز بکاپی ثبت نشده</td></tr><?php endif; ?>
</tbody></table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
