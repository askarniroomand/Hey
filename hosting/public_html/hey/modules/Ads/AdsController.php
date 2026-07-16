<?php
declare(strict_types=1);

namespace Hey\Modules\Ads;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use function Hey\Core\now_utc;

final class AdsController
{
    public function active(Request $request): void
    {
        $userId = $request->userId();
        $type = $request->query('type');
        $placement = $request->query('placement');

        $user = $userId ? Database::fetch('SELECT gender, age, city FROM users WHERE id=?', [$userId]) : null;

        $sql = "SELECT id, title, type, content, image_url, click_url, placement, priority
                FROM ads
                WHERE is_active = 1
                  AND (start_at IS NULL OR start_at <= UTC_TIMESTAMP())
                  AND (end_at IS NULL OR end_at >= UTC_TIMESTAMP())
                  AND (max_impressions IS NULL OR impression_count < max_impressions)";
        $params = [];
        if ($type) {
            $sql .= ' AND type = ?';
            $params[] = $type;
        }
        if ($placement) {
            $sql .= ' AND placement = ?';
            $params[] = $placement;
        }
        $sql .= ' ORDER BY priority DESC, id DESC LIMIT 20';

        $ads = Database::fetchAll($sql, $params);
        $filtered = [];
        foreach ($ads as $ad) {
            $full = Database::fetch('SELECT * FROM ads WHERE id=?', [$ad['id']]);
            if ($user && !$this->matchTarget($full, $user)) {
                continue;
            }
            $filtered[] = $ad;
        }
        Response::success($filtered);
    }

    public function event(Request $request): void
    {
        $adId = (int) $request->input('ad_id');
        $event = (string) $request->input('event');
        if (!in_array($event, ['impression', 'click', 'reward'], true)) {
            Response::error('رویداد نامعتبر', 422);
        }
        $ad = Database::fetch('SELECT id FROM ads WHERE id=?', [$adId]);
        if (!$ad) {
            Response::error('تبلیغ یافت نشد', 404);
        }

        Database::insert('ad_impressions', [
            'ad_id' => $adId,
            'user_id' => $request->userId(),
            'event' => $event,
            'device_id' => $request->header('x-device-id'),
            'created_at' => now_utc(),
        ]);

        if ($event === 'impression') {
            Database::query('UPDATE ads SET impression_count = impression_count + 1 WHERE id=?', [$adId]);
        } elseif ($event === 'click') {
            Database::query('UPDATE ads SET click_count = click_count + 1 WHERE id=?', [$adId]);
        }

        Response::success(null, 'ثبت شد');
    }

    private function matchTarget(array $ad, array $user): bool
    {
        if (($ad['target_gender'] ?? 'all') !== 'all' && $ad['target_gender'] !== $user['gender']) {
            return false;
        }
        if ($ad['target_min_age'] !== null && $user['age'] !== null && (int) $user['age'] < (int) $ad['target_min_age']) {
            return false;
        }
        if ($ad['target_max_age'] !== null && $user['age'] !== null && (int) $user['age'] > (int) $ad['target_max_age']) {
            return false;
        }
        if (!empty($ad['target_cities'])) {
            $cities = is_string($ad['target_cities']) ? json_decode($ad['target_cities'], true) : $ad['target_cities'];
            if (is_array($cities) && $cities !== [] && !in_array($user['city'], $cities, true)) {
                return false;
            }
        }
        return true;
    }
}
