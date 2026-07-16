<?php
declare(strict_types=1);

namespace Hey\Services;

use Hey\Core\Env;

/**
 * FCM Legacy HTTP API (compatible with shared hosting).
 * Prefer migrating to HTTP v1 when service account JSON is available.
 */
final class FcmService
{
    public function sendToToken(string $token, string $title, string $body, array $data = []): array
    {
        $serverKey = Env::get('FCM_SERVER_KEY', '');
        if ($serverKey === '' || $token === '') {
            return ['success' => false, 'error' => 'FCM پیکربندی نشده یا توکن خالی است'];
        }

        $payload = $this->buildPayload(
            ['to' => $token],
            $title,
            $body,
            $data
        );

        return $this->post($payload, $serverKey);
    }

    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): array
    {
        $serverKey = Env::get('FCM_SERVER_KEY', '');
        if ($serverKey === '' || $tokens === []) {
            return ['success' => false, 'error' => 'FCM پیکربندی نشده یا لیست توکن خالی است'];
        }

        $results = [];
        // FCM multicast max 1000
        foreach (array_chunk(array_values($tokens), 500) as $chunk) {
            $payload = $this->buildPayload(
                ['registration_ids' => $chunk],
                $title,
                $body,
                $data
            );
            $results[] = $this->post($payload, $serverKey);
        }
        return ['success' => true, 'batches' => $results];
    }

    /** High-priority heads-up payload for online devices (data + notification). */
    private function buildPayload(array $target, string $title, string $body, array $data): array
    {
        return array_merge($target, [
            'notification' => [
                'title' => $title,
                'body' => $body,
                'sound' => 'default',
                'android_channel_id' => 'hey_admin_push',
                'click_action' => 'OPEN_HEY',
            ],
            'data' => array_merge(
                ['title' => $title, 'body' => $body, 'type' => 'admin'],
                $this->stringify($data)
            ),
            'priority' => 'high',
            'content_available' => true,
            'time_to_live' => 86400,
            'android' => [
                'priority' => 'high',
                'ttl' => '86400s',
                'notification' => [
                    'channel_id' => 'hey_admin_push',
                    'sound' => 'default',
                    'default_vibrate_timings' => true,
                    'notification_priority' => 'PRIORITY_MAX',
                    'visibility' => 'public',
                ],
            ],
        ]);
    }

    private function post(array $payload, string $serverKey): array
    {
        $ch = curl_init('https://fcm.googleapis.com/fcm/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: key=' . $serverKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 20,
        ]);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno) {
            return ['success' => false, 'error' => $error];
        }
        $json = json_decode((string) $raw, true);
        return [
            'success' => $http >= 200 && $http < 300,
            'http' => $http,
            'response' => $json,
        ];
    }

    /** @return array<string, string> */
    private function stringify(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $out[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
        }
        return $out;
    }
}
