<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_require_login();
use Hey\Core\Database;
use function Hey\Core\now_utc;

$pageTitle = 'مدیریت تبلیغات';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_verify_csrf($_POST['csrf'] ?? null)) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        Database::insert('ads', [
            'title' => trim((string)$_POST['title']),
            'type' => $_POST['type'] ?? 'banner',
            'content' => $_POST['content'] ?? null,
            'image_url' => $_POST['image_url'] ?? null,
            'click_url' => $_POST['click_url'] ?? null,
            'placement' => $_POST['placement'] ?? 'home',
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'priority' => (int)($_POST['priority'] ?? 0),
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $ad = Database::fetch('SELECT is_active FROM ads WHERE id=?', [$id]);
        if ($ad) {
            Database::update('ads', ['is_active' => (int)$ad['is_active'] ? 0 : 1], 'id = :id', ['id' => $id]);
        }
    }
    header('Location: ads.php');
    exit;
}

$items = Database::fetchAll('SELECT * FROM ads ORDER BY id DESC');
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card card-soft">
      <div class="card-body">
        <h2 class="h6 mb-3">تبلیغ جدید</h2>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
          <input type="hidden" name="action" value="create">
          <div class="mb-2"><label class="form-label">عنوان</label><input name="title" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">نوع</label>
            <select name="type" class="form-select">
              <option value="banner">بنری</option>
              <option value="interstitial">تمام‌صفحه</option>
              <option value="native">Native</option>
              <option value="reward">Reward</option>
            </select>
          </div>
          <div class="mb-2"><label class="form-label">متن</label><textarea name="content" class="form-control" rows="2"></textarea></div>
          <div class="mb-2"><label class="form-label">تصویر URL</label><input name="image_url" class="form-control" dir="ltr"></div>
          <div class="mb-2"><label class="form-label">لینک</label><input name="click_url" class="form-control" dir="ltr"></div>
          <div class="mb-2"><label class="form-label">جایگاه</label><input name="placement" class="form-control" value="home"></div>
          <div class="mb-2"><label class="form-label">اولویت</label><input type="number" name="priority" class="form-control" value="0"></div>
          <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="act" checked><label class="form-check-label" for="act">فعال (نمایش در اپ)</label></div>
          <div class="form-text mb-2 small text-muted">جایگاه <code>home</code> روی صفحه اصلی اپ نشان داده می‌شود. برای بنر، تصویر URL یا متن پر کنید.</div>
          <button class="btn btn-hey w-100">ذخیره</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card card-soft table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr><th>عنوان</th><th>نوع</th><th>نمایش</th><th>کلیک</th><th>وضعیت</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $a): ?>
          <tr>
            <td><?= e($a['title']) ?></td>
            <td><?= e($a['type']) ?></td>
            <td><?= (int)$a['impression_count'] ?></td>
            <td><?= (int)$a['click_count'] ?></td>
            <td><?= (int)$a['is_active'] ? 'فعال' : 'خاموش' ?></td>
            <td>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(admin_csrf()) ?>">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button class="btn btn-sm btn-outline-primary">روشن/خاموش</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
