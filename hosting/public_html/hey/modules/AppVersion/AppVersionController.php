<?php
declare(strict_types=1);

namespace Hey\Modules\AppVersion;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;

final class AppVersionController
{
    public function check(Request $request): void
    {
        $code = (int) ($request->query('version_code') ?? $request->input('version_code') ?? 0);
        $platform = (string) ($request->query('platform') ?? 'android');

        $latest = Database::fetch(
            'SELECT * FROM app_versions WHERE platform=? AND is_active=1 ORDER BY version_code DESC LIMIT 1',
            [$platform]
        );
        if (!$latest) {
            Response::success([
                'update_available' => false,
                'force_update' => false,
            ]);
        }

        $force = (bool) $latest['force_update'] || $code < (int) $latest['min_supported_code'];
        Response::success([
            'update_available' => $code < (int) $latest['version_code'],
            'force_update' => $force,
            'latest' => [
                'version_name' => $latest['version_name'],
                'version_code' => (int) $latest['version_code'],
                'changelog' => $latest['changelog'],
                'download_url' => $latest['download_url'],
            ],
        ]);
    }

    public function publicSettings(Request $request): void
    {
        $rows = Database::fetchAll('SELECT key_name, value, type FROM settings WHERE is_public=1');
        $out = [];
        foreach ($rows as $r) {
            $out[$r['key_name']] = match ($r['type']) {
                'int' => (int) $r['value'],
                'bool' => in_array($r['value'], ['1', 'true', 'yes'], true),
                'json' => json_decode((string) $r['value'], true),
                default => $r['value'],
            };
        }
        Response::success($out);
    }
}
