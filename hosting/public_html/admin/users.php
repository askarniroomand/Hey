<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();

use Hey\Core\Database;

$pageTitle = 'مدیریت کاربران';
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$per = 20;
$offset = ($page - 1) * $per;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf($_POST['csrf'] ?? null)) {
    $id = (int) ($_POST['user_id'] ?? 0);
    $user = Database::fetch('SELECT id, is_active FROM users WHERE id=? AND deleted_at IS NULL', [$id]);
    if ($user) {
        Database::update('users', ['is_active' => (int) $user['is_active'] ? 0 : 1], 'id = :id', ['id' => $id]);
    }
    header('Location: users.php?q=' . urlencode($q));
    exit;
}

$where = 'deleted_at IS NULL';
$params = [];
if ($q !== '') {
    $where .= ' AND (full_name LIKE ? OR mobile LIKE ? OR city LIKE ?)';
    $params = ["%{$q}%", "%{$q}%", "%{$q}%"];
}
$total = (int) Database::fetch("SELECT COUNT(*) c FROM users WHERE {$where}", $params)['c'];
$items = Database::fetchAll(
    "SELECT id, full_name, mobile, age, gender, city, is_active, last_seen_at, created_at
     FROM users WHERE {$where} ORDER BY id DESC LIMIT {$per} OFFSET {$offset}",
    $params
);
$pages = (int) ceil(max(1, $total) / $per);

require __DIR__ . '/includes/header.php';
?>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="جستجو نام / موبایل / شهر"></div>
  <div class="col-auto"><button class="btn btn-hey">جستجو</button></div>
</form>

<div class="card card-soft">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr>
        <th>#</th><th>نام</th><th>موبایل</th><th>سن</th><th>جنسیت</th><th>شهر</th><th>وضعیت</th><th>آخرین بازدید</th><th></th>
      </tr></thead>
      <tbody>
      <?php foreach ($items as $u): ?>
        <tr>
          <td><?= (int)$u['id'] ?></td>
          <td><?= e($u['full_name']) ?></td>
          <td dir="ltr"><?= e($u['mobile']) ?></td>
          <td><?= e((string)$u['age']) ?></td>
          <td><?= e(match($u['gender']){'male'=>'مرد','female'=>'زن',default=>'نامشخص'}) ?></td>
          <td><?= e($u['city']) ?></td>
          <td><?= (int)$u['is_active'] ? '<span class="badge text-bg-success">فعال</span>' : '<span class="badge text-bg-secondary">غیرفعال</span>' ?></td>
          <td class="small"><?= e($u['last_seen_at'] ?? '—') ?></td>
          <td>
            <form method="post" class="d-inline">
              <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
              <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
              <button class="btn btn-sm btn-outline-primary" data-confirm="تغییر وضعیت کاربر؟">تغییر وضعیت</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="9" class="text-center text-muted py-4">کاربری یافت نشد</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<nav class="mt-3">
  <ul class="pagination">
    <?php for ($i=1;$i<=$pages;$i++): ?>
      <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($q) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
  </ul>
</nav>
<?php require __DIR__ . '/includes/footer.php'; ?>
