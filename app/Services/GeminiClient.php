<?php
declare(strict_types=1);

class GeminiClient
{
    private const BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public static function getApiKey(): string
    {
        return trim((string) env('GEMINI_API_KEY', ''));
    }

    public static function getModel(): string
    {
        $model = trim((string) env('GEMINI_MODEL', 'gemini-3.5-flash-lite'));
        return $model !== '' ? $model : 'gemini-3.5-flash-lite';
    }

    public static function isConfigured(): bool
    {
        return self::getApiKey() !== '';
    }

    /**
     * Generate a plain text or JSON response from Gemini API.
     *
     * @return array{ok:bool, text:string, error_code:string, error:string, http_status:int, model:string}
     */
    public static function generateText(
        string $prompt,
        string $systemInstruction = '',
        array $options = []
    ): array {
        $model = (string) ($options['model'] ?? self::getModel());
        $apiKey = self::getApiKey();

        if ($apiKey === '') {
            return self::fail('MISSING_API_KEY', 'GEMINI_API_KEY belum dikonfigurasi pada file .env.', 0, $model);
        }

        $prompt = trim($prompt);
        if ($prompt === '') {
            return self::fail('INVALID_INPUT', 'Prompt tidak boleh kosong.', 0, $model);
        }

        if (!function_exists('curl_init')) {
            return self::fail('MISSING_CURL', 'Ekstensi PHP cURL tidak aktif di server.', 0, $model);
        }

        $defaultMaxTokens = max(512, (int) env('GEMINI_MAX_OUTPUT_TOKENS', '2048'));
        $generationConfig = [
            'temperature' => $options['temperature'] ?? 0.2,
            'maxOutputTokens' => $options['max_tokens'] ?? $defaultMaxTokens,
        ];
        if (!empty($options['json_mode'])) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $contents = [];
        if (!empty($options['history']) && is_array($options['history'])) {
            foreach ($options['history'] as $turn) {
                $role = ($turn['role'] ?? 'user') === 'model' ? 'model' : 'user';
                $turnText = trim((string) ($turn['text'] ?? ''));
                if ($turnText !== '') {
                    $contents[] = [
                        'role' => $role,
                        'parts' => [['text' => $turnText]],
                    ];
                }
            }
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $prompt]],
        ];

        $payload = [
            'contents' => $contents,
            'generationConfig' => $generationConfig,
        ];

        if (trim($systemInstruction) !== '') {
            $payload['systemInstruction'] = [
                'parts' => [['text' => trim($systemInstruction)]],
            ];
        }

        $url = self::BASE_URL . rawurlencode($model) . ':generateContent';
        $timeout = max(5, (int) env('GEMINI_TIMEOUT', '20'));
        $maxRetries = max(0, min(2, (int) env('GEMINI_MAX_RETRIES', '1')));

        $res = self::requestWithRetry('POST', $url, $apiKey, $payload, $timeout, $maxRetries);
        if (!$res['ok']) {
            return self::fail($res['error_code'], $res['error'], $res['http_status'], $model);
        }

        $data = $res['data'];
        $candidate = $data['candidates'][0] ?? null;
        if (!is_array($candidate)) {
            $blockReason = $data['promptFeedback']['blockReason'] ?? '';
            if ($blockReason !== '') {
                return self::fail('SAFETY_BLOCKED', 'Permintaan dibatasi oleh filter keamanan API (' . $blockReason . ').', $res['http_status'], $model);
            }
            return self::fail('EMPTY_RESPONSE', 'API mengembalikan respons kosong.', $res['http_status'], $model);
        }

        $parts = $candidate['content']['parts'] ?? [];
        $textChunks = [];
        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $textChunks[] = $part['text'];
            }
        }
        $text = trim(implode("\n", $textChunks));

        $finishReason = strtoupper((string) ($candidate['finishReason'] ?? ''));

        if ($text === '') {
            return self::fail('EMPTY_RESPONSE', 'Teks jawaban API kosong (finishReason: ' . ($finishReason ?: 'UNKNOWN') . ').', $res['http_status'], $model);
        }

        $truncated = ($finishReason === 'MAX_TOKENS');
        if ($truncated) {
            error_log(sprintf('[AIKA GeminiClient] model=%s WARNING finishReason=MAX_TOKENS text_len=%d', $model, mb_strlen($text)));
        } elseif ($finishReason !== '' && $finishReason !== 'STOP') {
            error_log(sprintf('[AIKA GeminiClient] model=%s finishReason=%s text_len=%d', $model, $finishReason, mb_strlen($text)));
            return self::fail('INCOMPLETE_RESPONSE', 'Respons AI berhenti sebelum selesai (finishReason: ' . $finishReason . ').', $res['http_status'], $model);
        }

        return [
            'ok' => true,
            'text' => $text,
            'finish_reason' => $finishReason !== '' ? $finishReason : 'STOP',
            'truncated' => $truncated,
            'error_code' => '',
            'error' => '',
            'http_status' => $res['http_status'],
            'model' => $model,
        ];
    }

    /**
     * Generate and decode a JSON object from Gemini API.
     *
     * @return array{ok:bool, data:?array, error_code:string, error:string, http_status:int, model:string}
     */
    public static function generateJson(string $prompt, string $systemInstruction = '', array $options = []): array
    {
        $options['json_mode'] = true;
        $res = self::generateText($prompt, $systemInstruction, $options);
        if (!$res['ok']) {
            return [
                'ok' => false,
                'data' => null,
                'error_code' => $res['error_code'],
                'error' => $res['error'],
                'http_status' => $res['http_status'],
                'model' => $res['model'],
            ];
        }

        $raw = trim($res['text']);
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw) ?? $raw;
        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return [
                'ok' => false,
                'data' => null,
                'error_code' => 'INVALID_JSON',
                'error' => 'Format JSON dari API tidak valid.',
                'http_status' => $res['http_status'],
                'model' => $res['model'],
            ];
        }

        return [
            'ok' => true,
            'data' => $decoded,
            'error_code' => '',
            'error' => '',
            'http_status' => $res['http_status'],
            'model' => $res['model'],
        ];
    }

    /**
     * Verify API key validity and model reachability via GET /v1beta/models/{model}.
     *
     * @return array{ok:bool, status_label:string, message:string, error_code:string, http_status:int, model:string}
     */
    public static function healthCheck(): array
    {
        $model = self::getModel();
        $apiKey = self::getApiKey();

        if ($apiKey === '') {
            return [
                'ok' => false,
                'status_label' => 'API Key Kosong',
                'message' => 'GEMINI_API_KEY belum diisi pada file .env.',
                'error_code' => 'MISSING_API_KEY',
                'http_status' => 0,
                'model' => $model,
            ];
        }

        if (!function_exists('curl_init')) {
            return [
                'ok' => false,
                'status_label' => 'cURL Tidak Aktif',
                'message' => 'Ekstensi PHP cURL diperlukan untuk koneksi Gemini API.',
                'error_code' => 'MISSING_CURL',
                'http_status' => 0,
                'model' => $model,
            ];
        }

        $url = self::BASE_URL . rawurlencode($model) . ':generateContent';
        $payload = [
            'contents' => [['role' => 'user', 'parts' => [['text' => 'ping']]]],
            'generationConfig' => ['maxOutputTokens' => 1, 'temperature' => 0],
        ];
        $res = self::requestWithRetry('POST', $url, $apiKey, $payload, 8, 0);

        if (!$res['ok']) {
            return [
                'ok' => false,
                'status_label' => self::mapStatusLabel($res['error_code']),
                'message' => $res['error'],
                'error_code' => $res['error_code'],
                'http_status' => $res['http_status'],
                'model' => $model,
            ];
        }

        return [
            'ok' => true,
            'status_label' => 'Terhubung',
            'message' => 'Gemini API aktif (' . $model . ').',
            'error_code' => '',
            'http_status' => $res['http_status'],
            'model' => $model,
        ];
    }

    private static function requestWithRetry(
        string $method,
        string $url,
        string $apiKey,
        ?array $payload,
        int $timeout,
        int $maxRetries
    ): array {
        $attempt = 0;
        $lastResult = null;

        while ($attempt <= $maxRetries) {
            if ($attempt > 0) {
                usleep(400000);
            }

            $ch = curl_init($url);
            $headers = [
                'x-goog-api-key: ' . $apiKey,
                'Accept: application/json',
            ];

            $curlOpts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(8, $timeout),
                CURLOPT_SSL_VERIFYPEER => true,
            ];

            if ($method === 'POST') {
                $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
                if ($jsonBody === false) {
                    return ['ok' => false, 'error_code' => 'ENCODE_ERROR', 'error' => 'Gagal menyusun payload JSON.', 'http_status' => 0, 'data' => null];
                }
                $headers[] = 'Content-Type: application/json';
                $curlOpts[CURLOPT_POST] = true;
                $curlOpts[CURLOPT_POSTFIELDS] = $jsonBody;
            }

            $curlOpts[CURLOPT_HTTPHEADER] = $headers;
            curl_setopt_array($ch, $curlOpts);

            $rawBody = curl_exec($ch);
            $curlErrNo = curl_errno($ch);
            $curlErr = curl_error($ch);
            $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($curlErrNo !== 0) {
                $isTimeout = ($curlErrNo === CURLE_OPERATION_TIMEDOUT || $curlErrNo === 28);
                $code = $isTimeout ? 'TIMEOUT' : 'NETWORK_ERROR';
                $msg = $isTimeout
                    ? 'Koneksi ke Gemini API melebihi batas waktu (' . $timeout . ' detik).'
                    : 'Gagal terhubung ke server Gemini API (periksa koneksi internet).';

                $lastResult = ['ok' => false, 'error_code' => $code, 'error' => $msg, 'http_status' => 0, 'data' => null];
                $attempt++;
                continue;
            }

            $decoded = json_decode((string) $rawBody, true);

            if ($httpStatus >= 200 && $httpStatus < 300) {
                if (!is_array($decoded)) {
                    return ['ok' => false, 'error_code' => 'INVALID_RESPONSE', 'error' => 'Respons API bukan JSON yang valid.', 'http_status' => $httpStatus, 'data' => null];
                }
                return ['ok' => true, 'error_code' => '', 'error' => '', 'http_status' => $httpStatus, 'data' => $decoded];
            }

            $apiMsg = self::sanitizeErrorMessage((string) ($decoded['error']['message'] ?? ''), $apiKey);
            $apiStatus = (string) ($decoded['error']['status'] ?? '');

            if ($httpStatus === 429) {
                $lastResult = ['ok' => false, 'error_code' => 'RATE_LIMIT', 'error' => 'Batas permintaan (rate limit) Gemini API tercapai. Coba lagi beberapa saat.', 'http_status' => $httpStatus, 'data' => null];
                $attempt++;
                continue;
            }

            if ($httpStatus >= 500) {
                $lastResult = ['ok' => false, 'error_code' => 'SERVER_ERROR', 'error' => 'Server Gemini API sedang mengalami gangguan sementara.', 'http_status' => $httpStatus, 'data' => null];
                $attempt++;
                continue;
            }

            if ($httpStatus === 400 && (str_contains(strtoupper($apiMsg), 'API_KEY') || str_contains(strtoupper($apiMsg), 'API KEY'))) {
                return ['ok' => false, 'error_code' => 'INVALID_API_KEY', 'error' => 'API key Gemini tidak valid atau formatnya salah.', 'http_status' => $httpStatus, 'data' => null];
            }
            if ($httpStatus === 401) {
                return ['ok' => false, 'error_code' => 'UNAUTHORIZED', 'error' => 'API key Gemini tidak terautentikasi atau kedaluwarsa.', 'http_status' => $httpStatus, 'data' => null];
            }
            if ($httpStatus === 403) {
                $detail = $apiMsg !== '' ? $apiMsg : 'API key Gemini tidak memiliki izin untuk model ini.';
                return ['ok' => false, 'error_code' => 'FORBIDDEN', 'error' => $detail, 'http_status' => $httpStatus, 'data' => null];
            }

            return [
                'ok' => false,
                'error_code' => $apiStatus !== '' ? $apiStatus : 'HTTP_' . $httpStatus,
                'error' => $apiMsg !== '' ? $apiMsg : ('Permintaan API gagal dengan status HTTP ' . $httpStatus . '.'),
                'http_status' => $httpStatus,
                'data' => null,
            ];
        }

        return $lastResult ?? ['ok' => false, 'error_code' => 'UNKNOWN_ERROR', 'error' => 'Terjadi kesalahan tidak terduga pada koneksi API.', 'http_status' => 0, 'data' => null];
    }

    private static function sanitizeErrorMessage(string $msg, string $apiKey): string
    {
        if ($apiKey !== '' && str_contains($msg, $apiKey)) {
            $msg = str_replace($apiKey, '[REDACTED]', $msg);
        }
        return trim($msg);
    }

    private static function mapStatusLabel(string $code): string
    {
        return match ($code) {
            'MISSING_API_KEY' => 'API Key Kosong',
            'INVALID_API_KEY', 'UNAUTHORIZED' => 'API Key Tidak Valid',
            'FORBIDDEN' => 'Izin Ditolak',
            'RATE_LIMIT' => 'Rate Limit',
            'TIMEOUT' => 'Timeout',
            'NETWORK_ERROR' => 'Koneksi Terputus',
            default => 'Gangguan API',
        };
    }

    private static function fail(string $code, string $msg, int $httpStatus, string $model): array
    {
        error_log(sprintf('[AIKA GeminiClient] model=%s code=%s http=%d msg=%s', $model, $code, $httpStatus, self::sanitizeErrorMessage($msg, self::getApiKey())));
        return [
            'ok' => false,
            'text' => '',
            'finish_reason' => '',
            'truncated' => false,
            'error_code' => $code,
            'error' => $msg,
            'http_status' => $httpStatus,
            'model' => $model,
        ];
    }
}
