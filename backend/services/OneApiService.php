<?php
declare(strict_types=1);

namespace Hey\Services;

use Hey\Core\Database;
use Hey\Core\Env;

/**
 * One-API client — token NEVER leaves the server.
 * Endpoint: https://api.one-api.ir/openai/v1/chat/completions
 * Header: one-api-token
 *
 * پاسخ one-api.ir معمولاً به شکل زیر است:
 * { "status": 200, "result": { "choices": [...], "usage": {...} } }
 * و گاهی مستقیماً فرمت OpenAI.
 */
final class OneApiService
{
    public function chat(
        array $messages,
        ?string $model = null,
        float $temperature = 0.7,
        ?int $userId = null,
        ?int $adminId = null,
        string $endpointLabel = 'chat'
    ): array {
        $url = Env::get('ONE_API_URL', 'https://api.one-api.ir/openai/v1/chat/completions');
        $token = trim((string) Env::get('ONE_API_TOKEN', ''));
        $model = $model ?: Env::get('ONE_API_MODEL', 'gpt-4.1-nano');
        $timeout = Env::int('ONE_API_TIMEOUT', 45);

        if ($token === '') {
            return [
                'success' => false,
                'error' => 'توکن One-API پیکربندی نشده است',
                'content' => null,
            ];
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ];

        $start = microtime(true);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'one-api-token: ' . $token,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $latency = (int) ((microtime(true) - $start) * 1000);

        if ($errno || $raw === false) {
            $this->logUsage($userId, $adminId, $endpointLabel, $model, 0, 0, $latency, false, $error);
            return [
                'success' => false,
                'error' => 'خطا در ارتباط با سرویس هوش مصنوعی: ' . ($error ?: 'timeout'),
                'content' => null,
            ];
        }

        $json = json_decode((string) $raw, true);
        if (!is_array($json)) {
            $this->logUsage($userId, $adminId, $endpointLabel, $model, 0, 0, $latency, false, 'invalid json');
            return ['success' => false, 'error' => 'پاسخ نامعتبر از سرویس AI', 'content' => null];
        }

        // one-api wrapper OR pure OpenAI
        $body = isset($json['result']) && is_array($json['result']) ? $json['result'] : $json;
        $apiStatus = $json['status'] ?? $http;

        if ($http >= 400 || (is_numeric($apiStatus) && (int) $apiStatus >= 400)) {
            $msg = $this->extractErrorMessage($json, $body);
            $this->logUsage($userId, $adminId, $endpointLabel, $model, 0, 0, $latency, false, $msg);
            return ['success' => false, 'error' => $msg, 'content' => null, 'raw' => $json];
        }

        $content = $body['choices'][0]['message']['content']
            ?? $body['choices'][0]['text']
            ?? $json['result']['choices'][0]['message']['content']
            ?? null;

        if ($content === null || $content === '') {
            // sometimes error nested even with 200
            if (isset($json['error']) || isset($body['error'])) {
                $msg = $this->extractErrorMessage($json, $body);
                $this->logUsage($userId, $adminId, $endpointLabel, $model, 0, 0, $latency, false, $msg);
                return ['success' => false, 'error' => $msg, 'content' => null, 'raw' => $json];
            }
            $this->logUsage($userId, $adminId, $endpointLabel, $model, 0, 0, $latency, false, 'empty content');
            return [
                'success' => false,
                'error' => 'پاسخ خالی از هوش مصنوعی دریافت شد',
                'content' => null,
                'raw' => $json,
            ];
        }

        $tokensIn = (int) ($body['usage']['prompt_tokens'] ?? $json['usage']['prompt_tokens'] ?? 0);
        $tokensOut = (int) ($body['usage']['completion_tokens'] ?? $json['usage']['completion_tokens'] ?? 0);

        $this->logUsage($userId, $adminId, $endpointLabel, $model, $tokensIn, $tokensOut, $latency, true, null);

        return [
            'success' => true,
            'content' => is_string($content) ? $content : json_encode($content, JSON_UNESCAPED_UNICODE),
            'model' => $body['model'] ?? $model,
            'tokens_in' => $tokensIn,
            'tokens_out' => $tokensOut,
            'latency_ms' => $latency,
            'raw' => $json,
        ];
    }

    public function health(): array
    {
        $start = microtime(true);
        $result = $this->chat([
            ['role' => 'user', 'content' => 'فقط بگو: ok'],
        ], Env::get('ONE_API_MODEL', 'gpt-4.1-nano'), 0, null, null, 'health');
        $latency = (int) ((microtime(true) - $start) * 1000);

        return [
            'service' => 'one_api',
            'status' => $result['success'] ? 'up' : 'down',
            'latency_ms' => $result['latency_ms'] ?? $latency,
            'message' => $result['success'] ? 'سالم' : ($result['error'] ?? 'خطا'),
        ];
    }

    private function extractErrorMessage(array $json, array $body): string
    {
        $candidates = [
            $json['error']['message'] ?? null,
            $json['error'] ?? null,
            $json['message'] ?? null,
            $body['error']['message'] ?? null,
            $body['error'] ?? null,
            $body['message'] ?? null,
        ];
        foreach ($candidates as $c) {
            if (is_string($c) && $c !== '') {
                return $c;
            }
            if (is_array($c) && isset($c['message']) && is_string($c['message'])) {
                return $c['message'];
            }
        }
        return 'خطای سرویس هوش مصنوعی';
    }

    private function logUsage(
        ?int $userId,
        ?int $adminId,
        string $endpoint,
        string $model,
        int $tin,
        int $tout,
        int $latency,
        bool $success,
        ?string $error
    ): void {
        try {
            Database::insert('ai_usage', [
                'user_id' => $userId,
                'admin_id' => $adminId,
                'endpoint' => $endpoint,
                'model' => $model,
                'tokens_in' => $tin,
                'tokens_out' => $tout,
                'latency_ms' => $latency,
                'success' => $success ? 1 : 0,
                'error_message' => $error ? mb_substr($error, 0, 500) : null,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // جدول ممکن است نباشد؛ لاگ نکن که کل AI بترکد
            error_log('ai_usage log failed: ' . $e->getMessage());
        }
    }
}
