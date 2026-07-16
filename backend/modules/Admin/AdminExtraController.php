<?php
declare(strict_types=1);

namespace Hey\Modules\Admin;

use Hey\Core\Database;
use Hey\Core\Env;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Services\PasswordService;
use function Hey\Core\now_utc;

/**
 * Backup, Roles, Files, Versions admin API extensions
 */
final class AdminExtraController
{
    public function backups(Request $request): void
    {
        if ($request->method() === 'GET') {
            Response::success(Database::fetchAll('SELECT * FROM backups ORDER BY id DESC LIMIT 50'));
        }

        // trigger manual backup
        $host = Env::get('DB_HOST', 'localhost');
        $name = Env::get('DB_NAME', 'hey_db');
        $user = Env::get('DB_USER', 'root');
        $pass = Env::get('DB_PASS', '');
        $dir = dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = 'hey_manual_' . gmdate('Ymd_His') . '.sql.gz';
        $path = $dir . '/' . $filename;
        $cmd = sprintf(
            'mysqldump -h%s -u%s -p%s %s 2>/dev/null | gzip > %s',
            escapeshellarg($host),
            escapeshellarg($user),
            escapeshellarg($pass),
            escapeshellarg($name),
            escapeshellarg($path)
        );
        // mysqldump -pPASSWORD without space
        $cmd = sprintf(
            'mysqldump -h%s -u%s -p%s %s 2>/dev/null | gzip > %s',
            $host,
            $user,
            $pass,
            $name,
            escapeshellarg($path)
        );
        exec($cmd, $out, $code);
        $status = ($code === 0 && is_file($path)) ? 'success' : 'failed';
        $id = Database::insert('backups', [
            'filename' => $filename,
            'path' => $path,
            'size_bytes' => is_file($path) ? filesize($path) : 0,
            'type' => 'manual',
            'status' => $status,
            'created_by' => $request->adminId(),
            'created_at' => now_utc(),
        ]);
        Response::success(Database::fetch('SELECT * FROM backups WHERE id=?', [$id]), 'بکاپ انجام شد', 201);
    }

    public function roles(Request $request): void
    {
        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY id');
        foreach ($roles as &$r) {
            $r['permissions'] = Database::fetchAll(
                'SELECT p.* FROM permissions p
                 JOIN role_permissions rp ON rp.permission_id = p.id
                 WHERE rp.role_id = ?',
                [$r['id']]
            );
        }
        Response::success($roles);
    }

    public function permissions(Request $request): void
    {
        Response::success(Database::fetchAll('SELECT * FROM permissions ORDER BY module, id'));
    }

    public function files(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $per = min(100, max(1, (int) $request->query('per_page', 30)));
        $offset = ($page - 1) * $per;
        $total = (int) Database::fetch('SELECT COUNT(*) c FROM files')['c'];
        $items = Database::fetchAll(
            "SELECT f.*, u.full_name FROM files f LEFT JOIN users u ON u.id=f.user_id
             ORDER BY f.id DESC LIMIT {$per} OFFSET {$offset}"
        );
        Response::paginated($items, $page, $per, $total);
    }

    public function versions(Request $request): void
    {
        if ($request->method() === 'GET') {
            Response::success(Database::fetchAll('SELECT * FROM app_versions ORDER BY version_code DESC'));
        }
        $id = Database::insert('app_versions', [
            'platform' => $request->input('platform') ?? 'android',
            'version_name' => (string) $request->input('version_name'),
            'version_code' => (int) $request->input('version_code'),
            'force_update' => (int) ($request->input('force_update') ?? 0),
            'min_supported_code' => (int) ($request->input('min_supported_code') ?? 1),
            'changelog' => $request->input('changelog'),
            'download_url' => $request->input('download_url'),
            'is_active' => 1,
            'released_at' => now_utc(),
            'created_at' => now_utc(),
        ]);
        Response::success(Database::fetch('SELECT * FROM app_versions WHERE id=?', [$id]), 'نسخه ثبت شد', 201);
    }

    public function changePassword(Request $request): void
    {
        $adminId = (int) $request->adminId();
        $current = (string) $request->input('current_password');
        $new = (string) $request->input('new_password');
        if (strlen($new) < 8) {
            Response::error('رمز جدید حداقل ۸ کاراکتر', 422);
        }
        $admin = Database::fetch('SELECT password_hash FROM admin_users WHERE id=?', [$adminId]);
        $ps = new PasswordService();
        if (!$ps->verify($current, $admin['password_hash'])) {
            Response::error('رمز فعلی اشتباه است', 400);
        }
        Database::update('admin_users', [
            'password_hash' => $ps->hash($new),
            'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $adminId]);
        Response::success(null, 'رمز مدیر تغییر کرد');
    }

    public function inactiveUsers(Request $request): void
    {
        $days = max(1, (int) ($request->query('days') ?? 7));
        $items = Database::fetchAll(
            "SELECT id, full_name, mobile, city, last_seen_at, created_at
             FROM users
             WHERE deleted_at IS NULL
               AND (last_seen_at IS NULL OR last_seen_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL {$days} DAY))
             ORDER BY last_seen_at ASC
             LIMIT 200"
        );
        Response::success(['days' => $days, 'users' => $items, 'count' => count($items)]);
    }

    public function aiUsage(Request $request): void
    {
        $items = Database::fetchAll(
            'SELECT DATE(created_at) d, COUNT(*) requests,
                    SUM(tokens_in) tin, SUM(tokens_out) tout,
                    SUM(CASE WHEN success=0 THEN 1 ELSE 0 END) errors
             FROM ai_usage
             WHERE created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)
             GROUP BY DATE(created_at) ORDER BY d DESC'
        );
        $balanceHint = Database::fetch(
            "SELECT value FROM settings WHERE key_name='one_api_balance_hint'"
        );
        Response::success([
            'daily' => $items,
            'balance_hint' => $balanceHint['value'] ?? null,
            'note' => 'اعتبار One-API از پنل one-api.ir قابل مشاهده است؛ در صورت نیاز در settings.one_api_balance_hint ثبت کنید.',
        ]);
    }
}
