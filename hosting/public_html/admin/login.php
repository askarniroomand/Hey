<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

use Hey\Core\Database;
use Hey\Services\PasswordService;
use Hey\Services\RateLimiter;
use function Hey\Core\client_ip;
use function Hey\Core\now_utc;

$error = '';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $limiter = new RateLimiter();
        if (!$limiter->checkAuth(client_ip())) {
            $error = 'تعداد تلاش‌ها زیاد است. بعداً تلاش کنید.';
        } else {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $admin = Database::fetch(
                'SELECT * FROM admin_users WHERE username = ?',
                [$username]
            );
            $ps = new PasswordService();
            if (!$admin || !(int) $admin['is_active'] || !$ps->verify($password, $admin['password_hash'])) {
                $error = 'نام کاربری یا رمز عبور اشتباه است.';
            } else {
                $token = bin2hex(random_bytes(32));
                $csrf = bin2hex(random_bytes(32));
                $ttl = (int) (\Hey\Core\Env::int('ADMIN_SESSION_TTL', 28800));
                Database::insert('admin_sessions', [
                    'admin_id' => (int) $admin['id'],
                    'session_token' => $token,
                    'csrf_token' => $csrf,
                    'ip_address' => client_ip(),
                    'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttl),
                    'created_at' => now_utc(),
                ]);
                Database::update('admin_users', [
                    'last_login_at' => now_utc(),
                    'last_login_ip' => client_ip(),
                ], 'id = :id', ['id' => (int) $admin['id']]);

                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_token'] = $token;
                $_SESSION['csrf_token'] = $csrf;
                header('Location: index.php');
                exit;
            }
        }
    } catch (Throwable $ex) {
        error_log('[admin login] ' . $ex->getMessage());
        $error = 'خطا در ارتباط با سرور. تنظیمات دیتابیس را بررسی کنید.';
    }
}
$usernameVal = e($_POST['username'] ?? '');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ورود | پنل Hey</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <style>
    @import url('https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css');
    * { box-sizing: border-box; font-family: Vazirmatn, Tahoma, sans-serif; }
    body {
      margin: 0;
      min-height: 100vh;
      background: radial-gradient(circle at top right, #ede7ff, #f4f6fb 55%);
    }
    .login-wrap {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }
    .login-card {
      width: min(440px, 100%);
      background: #fff;
      border-radius: 24px;
      box-shadow: 0 20px 60px rgba(124, 77, 255, 0.18);
      padding: 2rem 1.75rem;
    }
    .brand { color: #7C4DFF; font-size: 2.2rem; font-weight: 800; margin: 0; }
    .sub { color: #64748b; margin-bottom: 1.5rem; }
    .form-control {
      min-height: 52px;
      border-radius: 12px;
      border: 1px solid #d0d5dd;
      background: #fff !important;
      color: #111 !important;
      font-size: 1rem;
    }
    .form-control:focus {
      border-color: #7C4DFF;
      box-shadow: 0 0 0 3px rgba(124,77,255,.15);
    }
    .form-label { font-weight: 600; color: #334155; }
    .btn-hey {
      min-height: 52px;
      border: 0;
      border-radius: 12px;
      background: linear-gradient(135deg, #7C4DFF, #5E35B1);
      color: #fff !important;
      font-weight: 700;
    }
    .btn-hey:hover { filter: brightness(1.05); color: #fff; }
    .hint { color: #94a3b8; font-size: .85rem; margin-top: 1.25rem; text-align: center; }
  </style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="text-center">
      <p class="brand">Hey</p>
      <p class="sub">پنل مدیریت DevDasht</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="on">
      <div class="mb-3">
        <label class="form-label" for="username">نام کاربری</label>
        <input
          id="username"
          type="text"
          name="username"
          class="form-control form-control-lg"
          required
          autofocus
          placeholder="admin"
          value="<?= $usernameVal ?>"
        >
      </div>
      <div class="mb-4">
        <label class="form-label" for="password">رمز عبور</label>
        <input
          id="password"
          type="password"
          name="password"
          class="form-control form-control-lg"
          required
          placeholder="رمز عبور"
        >
      </div>
      <button class="btn btn-hey btn-lg w-100" type="submit">ورود به پنل</button>
    </form>
    <p class="hint">در صورت فراموشی رمز با پشتیبانی تلگرام @MRROBOT_DT در ارتباط باشید.</p>
  </div>
</div>
</body>
</html>
