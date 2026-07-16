<?php
$current = basename($_SERVER['PHP_SELF'] ?? '');
$menu = [
  ['dashboard.php', 'bi-speedometer2', 'داشبورد'],
  ['users.php', 'bi-people', 'کاربران'],
  ['reminders.php', 'bi-alarm', 'هشدارها'],
  ['ads.php', 'bi-badge-ad', 'تبلیغات'],
  ['notifications.php', 'bi-bell', 'اعلان‌ها'],
  ['versions.php', 'bi-phone', 'نسخه برنامه'],
  ['settings.php', 'bi-gear', 'تنظیمات'],
  ['api-keys.php', 'bi-key', 'مدیریت API'],
  ['ai-center.php', 'bi-robot', 'مرکز هوش مصنوعی'],
  ['reports.php', 'bi-graph-up', 'گزارش‌ها'],
  ['logs.php', 'bi-journal-text', 'لاگ‌ها'],
  ['backups.php', 'bi-cloud-arrow-down', 'بکاپ'],
  ['files.php', 'bi-folder', 'فایل‌ها'],
  ['roles.php', 'bi-shield-lock', 'نقش‌ها'],
  ['permissions.php', 'bi-key-fill', 'دسترسی‌ها'],
];
?>
<aside id="sidebar" class="sidebar border-start bg-white">
  <div class="sidebar-brand p-3 border-bottom">
    <div class="fw-bold text-primary fs-5">Hey</div>
    <div class="small text-muted"><?= e(ADMIN_BRAND) ?> Admin</div>
  </div>
  <nav class="nav flex-column p-2">
    <?php foreach ($menu as [$file, $icon, $label]): ?>
      <a class="nav-link sidebar-link <?= $current === $file ? 'active' : '' ?>" href="<?= e($file) ?>">
        <i class="bi <?= e($icon) ?> ms-2"></i><?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </nav>
</aside>
