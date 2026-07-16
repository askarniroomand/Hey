<?php
declare(strict_types=1);

namespace Hey\Services;

use Hey\Core\Database;
use Hey\Core\Env;
use function Hey\Core\storage_path;
use function Hey\Core\uuid_v4;

final class FileService
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
    ];

    public function storeUpload(array $file, ?int $userId, string $folder = 'users'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'آپلود ناموفق بود'];
        }

        $maxMb = Env::int('UPLOAD_MAX_MB', 5);
        if (($file['size'] ?? 0) > $maxMb * 1024 * 1024) {
            return ['success' => false, 'error' => "حداکثر حجم فایل {$maxMb} مگابایت است"];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        if (!isset(self::ALLOWED_MIME[$mime])) {
            return ['success' => false, 'error' => 'نوع فایل مجاز نیست'];
        }

        $ext = self::ALLOWED_MIME[$mime];
        $uuid = uuid_v4();
        $rel = sprintf('%s/%s/%s.%s', $folder, date('Y/m'), $uuid, $ext);
        $absDir = storage_path('uploads/' . dirname($rel));
        if (!is_dir($absDir) && !mkdir($absDir, 0755, true) && !is_dir($absDir)) {
            return ['success' => false, 'error' => 'ایجاد پوشه آپلود ناموفق بود'];
        }
        $abs = storage_path('uploads/' . $rel);
        if (!move_uploaded_file($file['tmp_name'], $abs)) {
            return ['success' => false, 'error' => 'ذخیره فایل ناموفق بود'];
        }

        $id = Database::insert('files', [
            'user_id' => $userId,
            'disk_path' => $rel,
            'original_name' => mb_substr((string) ($file['name'] ?? 'file'), 0, 200),
            'mime' => $mime,
            'size_bytes' => (int) $file['size'],
            'checksum' => hash_file('sha256', $abs),
            'visibility' => 'private',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return [
            'success' => true,
            'file' => [
                'id' => $id,
                'path' => $rel,
                'url' => '/v1/files/' . $id,
                'mime' => $mime,
                'size' => (int) $file['size'],
            ],
        ];
    }
}
