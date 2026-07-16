<?php
declare(strict_types=1);

use Hey\Core\Database;
use Hey\Core\Env;

$host = Env::get('DB_HOST', 'localhost');
$name = Env::get('DB_NAME', 'hey_db');
$user = Env::get('DB_USER', 'root');
$pass = Env::get('DB_PASS', '');

$dir = dirname(__DIR__) . '/storage/backups';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$filename = 'hey_' . gmdate('Ymd_His') . '.sql.gz';
$path = $dir . '/' . $filename;

$cmd = sprintf(
    'mysqldump -h%s -u%s -p%s %s 2>/dev/null | gzip > %s',
    escapeshellarg($host),
    escapeshellarg($user),
    escapeshellarg($pass),
    escapeshellarg($name),
    escapeshellarg($path)
);
// Note: -p with password attached without space for mysqldump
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
$size = is_file($path) ? filesize($path) : 0;

Database::insert('backups', [
    'filename' => $filename,
    'path' => $path,
    'size_bytes' => $size,
    'type' => 'auto',
    'status' => $status,
    'created_at' => gmdate('Y-m-d H:i:s'),
]);

// keep last 14
$old = Database::fetchAll("SELECT id, path FROM backups WHERE type='auto' ORDER BY id DESC LIMIT 100 OFFSET 14");
foreach ($old as $b) {
    if (is_file($b['path'])) {
        @unlink($b['path']);
    }
    Database::query('DELETE FROM backups WHERE id=?', [$b['id']]);
}
