<?php
declare(strict_types=1);

namespace Hey\Modules\File;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use function Hey\Core\storage_path;

final class FileController
{
    public function show(Request $request): void
    {
        $id = (int) $request->getAttribute('id');
        $userId = (int) $request->userId();
        $file = Database::fetch('SELECT * FROM files WHERE id=?', [$id]);
        if (!$file) {
            Response::error('فایل یافت نشد', 404);
        }
        // private files only for owner or public
        if ($file['visibility'] === 'private' && (int) $file['user_id'] !== $userId) {
            Response::error('دسترسی غیرمجاز', 403);
        }
        $path = storage_path('uploads/' . $file['disk_path']);
        if (!is_file($path)) {
            Response::error('فایل روی دیسک نیست', 404);
        }
        header('Content-Type: ' . $file['mime']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename((string) $file['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
