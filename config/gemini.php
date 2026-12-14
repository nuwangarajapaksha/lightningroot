<?php
require_once __DIR__ . '/env.php';

class GeminiServiceException extends RuntimeException {
    private $httpStatus;
    private $upstreamStatus;
    private $operation;
    private $upstreamErrorStatus;
    private $upstreamErrorCategory;
    private $upstreamBodyFormat;

    public function __construct(
        string $message,
        int $httpStatus = 502,
        ?int $upstreamStatus = null,
        ?string $operation = null,
        ?string $upstreamErrorStatus = null,
        ?string $upstreamErrorCategory = null,
        ?string $upstreamBodyFormat = null
    ) {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
        $this->upstreamStatus = $upstreamStatus;
        $this->operation = $operation;
        $this->upstreamErrorStatus = $upstreamErrorStatus;
        $this->upstreamErrorCategory = $upstreamErrorCategory;
        $this->upstreamBodyFormat = $upstreamBodyFormat;
    }

    public function httpStatus(): int {
        return $this->httpStatus;
    }

    public function upstreamStatus(): ?int {
        return $this->upstreamStatus;
    }

    public function operation(): ?string {
        return $this->operation;
    }

    public function upstreamErrorStatus(): ?string {
        return $this->upstreamErrorStatus;
    }

    public function upstreamErrorCategory(): ?string {
        return $this->upstreamErrorCategory;
    }

    public function upstreamBodyFormat(): ?string {
        return $this->upstreamBodyFormat;
    }
}

function gemini_error_category(int $httpStatus, string $providerStatus, string $providerMessage): string {
    $providerStatus = strtoupper($providerStatus);
    $providerMessage = strtolower($providerMessage);

    if (preg_match('/api[ _-]?key/', $providerMessage) && preg_match('/invalid|not valid|expired|disabled|missing/', $providerMessage)) {
        return 'api_key_rejected';
    }
    if (preg_match('/model.{0,100}(not found|unavailable|not available|not supported)|not found.{0,100}model/', $providerMessage)) {
        return 'model_unavailable';
    }
    if ($httpStatus === 429 || $providerStatus === 'RESOURCE_EXHAUSTED') {
        return 'quota_or_rate_limit';
    }
    if ($providerStatus === 'PERMISSION_DENIED') {
        return 'permission_denied';
    }
    if ($providerStatus === 'INVALID_ARGUMENT') {
        return 'invalid_request';
    }

    return 'provider_error';
}

function gemini_supported_languages(): array {
    return [
        'English',
        'Arabic',
        'Bengali',
        'Bulgarian',
        'Burmese',
        'Chinese (Simplified)',
        'Chinese (Traditional)',
        'Croatian',
        'Czech',
        'Danish',
        'Dutch',
        'Estonian',
        'Finnish',
        'French',
        'Georgian',
        'German',
        'Greek',
        'Gujarati',
        'Hebrew',
        'Hindi',
        'Hungarian',
        'Indonesian',
        'Italian',
        'Japanese',
        'Kannada',
        'Khmer',
        'Korean',
        'Lao',
        'Latvian',
        'Lithuanian',
        'Malay',
        'Malayalam',
        'Marathi',
        'Nepali',
        'Norwegian',
        'Persian',
        'Polish',
        'Portuguese',
        'Punjabi',
        'Romanian',
        'Russian',
        'Serbian',
        'Sinhala',
        'Slovak',
        'Slovenian',
        'Spanish',
        'Swahili',
        'Swedish',
        'Tagalog',
        'Tamil',
        'Telugu',
        'Thai',
        'Turkish',
        'Ukrainian',
        'Urdu',
        'Vietnamese',
    ];
}

function gemini_encryption_key(): string {
    $secret = required_env('USER_API_KEY_ENCRYPTION_KEY');
    if (strlen($secret) < 32) {
        throw new RuntimeException('The API-key encryption secret must be at least 32 characters.');
    }

    return hash('sha256', $secret, true);
}

function encrypt_gemini_api_key(string $apiKey, int $userId): string {
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('OpenSSL support is required to store AI credentials securely.');
    }

    $key = gemini_encryption_key();
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($apiKey, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'lightningroot:user-gemini-key:v1:' . $userId, 16);
    if (!is_string($ciphertext)) {
        throw new RuntimeException('Could not encrypt the Gemini API key.');
    }

    return 'v1:' . base64_encode($iv . $tag . $ciphertext);
}

function decrypt_gemini_api_key(string $encryptedKey, int $userId): string {
    if (!function_exists('openssl_decrypt') || strpos($encryptedKey, 'v1:') !== 0) {
        throw new RuntimeException('The stored Gemini API key cannot be decrypted.');
    }

    $payload = base64_decode(substr($encryptedKey, 3), true);
    if ($payload === false || strlen($payload) < 29) {
        throw new RuntimeException('The stored Gemini API key is invalid.');
    }

    $key = gemini_encryption_key();
    $iv = substr($payload, 0, 12);
    $tag = substr($payload, 12, 16);
    $ciphertext = substr($payload, 28);
    $apiKey = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'lightningroot:user-gemini-key:v1:' . $userId);
    if (!is_string($apiKey) || $apiKey === '') {
        throw new RuntimeException('The stored Gemini API key cannot be decrypted.');
    }

    return $apiKey;
}

function save_gemini_api_key(PDO $pdo, int $userId, string $apiKey): void {
    $stmt = $pdo->prepare('
        INSERT INTO user_ai_credentials (user_id, provider, encrypted_api_key, updated_at)
        VALUES (:user_id, :provider, :encrypted_api_key, NOW())
        ON CONFLICT (user_id) DO UPDATE
        SET provider = EXCLUDED.provider,
            encrypted_api_key = EXCLUDED.encrypted_api_key,
            updated_at = NOW()
    ');
    $stmt->execute([
        ':user_id' => $userId,
        ':provider' => 'google_gemini',
        ':encrypted_api_key' => encrypt_gemini_api_key($apiKey, $userId),
    ]);
}

function user_has_gemini_api_key(PDO $pdo, int $userId): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM user_ai_credentials WHERE user_id = :user_id AND provider = :provider');
    $stmt->execute([':user_id' => $userId, ':provider' => 'google_gemini']);
    return (bool)$stmt->fetchColumn();
}

function user_gemini_api_key(PDO $pdo, int $userId): string {
    $stmt = $pdo->prepare('SELECT encrypted_api_key FROM user_ai_credentials WHERE user_id = :user_id AND provider = :provider');
    $stmt->execute([':user_id' => $userId, ':provider' => 'google_gemini']);
    $encryptedKey = $stmt->fetchColumn();
    if (!is_string($encryptedKey) || $encryptedKey === '') {
        throw new RuntimeException('Add your Gemini API key in your profile before generating media content.');
    }

    return decrypt_gemini_api_key($encryptedKey, $userId);
}

function gemini_http_request(string $url, string $apiKey, string $method, ?string $body = null, array $headers = [], bool $includeApiKey = true, string $operation = 'request'): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required for Gemini media tools.');
    }

    $responseHeaders = [];
    $requestHeaders = $includeApiKey ? array_merge(['x-goog-api-key: ' . $apiKey], $headers) : $headers;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $requestHeaders,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 300,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $headerLine) use (&$responseHeaders): int {
            $length = strlen($headerLine);
            $parts = explode(':', $headerLine, 2);
            if (count($parts) === 2) {
                $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }

            return $length;
        },
    ]);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    }

    $responseBody = curl_exec($curl);
    $httpStatus = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($responseBody === false) {
        throw new GeminiServiceException('Could not connect to Google Gemini. Please try again.', 502, null, $operation);
    }
    $decoded = json_decode($responseBody, true);
    if ($httpStatus < 200 || $httpStatus >= 300) {
        $providerErrorValue = is_array($decoded) ? ($decoded['error'] ?? null) : null;
        $providerError = is_array($providerErrorValue) ? $providerErrorValue : [];
        $providerStatus = isset($providerError['status']) && is_string($providerError['status'])
            && preg_match('/^[A-Z][A-Z0-9_]{0,63}$/', $providerError['status'])
            ? $providerError['status']
            : null;
        $providerMessage = isset($providerError['message']) && is_string($providerError['message'])
            ? $providerError['message']
            : (is_string($providerErrorValue) ? $providerErrorValue : '');
        if ($providerMessage === '' && is_array($decoded) && isset($decoded['message']) && is_string($decoded['message'])) {
            $providerMessage = $decoded['message'];
        }
        $errorCategory = gemini_error_category($httpStatus, $providerStatus ?? '', $providerMessage);
        $bodyFormat = is_array($decoded)
            ? (array_key_exists('error', $decoded) ? 'json_error' : 'json_other')
            : (trim($responseBody) === '' ? 'empty' : (stripos((string)($responseHeaders['content-type'] ?? ''), 'text/html') !== false ? 'html' : 'non_json'));
        $message = 'Google Gemini could not process this request. Check your API key, model access, and quota.';
        if ($httpStatus === 413) {
            $message = 'This media file is too large for Gemini.';
        } elseif ($httpStatus === 429) {
            $message = 'The Gemini API quota or rate limit was reached. Check your Google AI Studio account.';
        } elseif ($httpStatus >= 500) {
            $message = 'Google Gemini is temporarily unavailable. Please try again.';
        } elseif ($errorCategory === 'api_key_rejected') {
            $message = 'Google Gemini rejected the API key. Verify it in Google AI Studio and save the correct key in your profile.';
        } elseif ($errorCategory === 'model_unavailable') {
            $message = 'The selected Gemini model is not available to this API key. Check model access in Google AI Studio.';
        }

        throw new GeminiServiceException($message, 502, $httpStatus, $operation, $providerStatus, $errorCategory, $bodyFormat);
    }

    return [
        'body' => is_array($decoded) ? $decoded : [],
        'headers' => $responseHeaders,
        'status' => $httpStatus,
    ];
}

function gemini_interaction_text(array $interaction): string {
    if (isset($interaction['output_text']) && is_string($interaction['output_text'])) {
        return trim($interaction['output_text']);
    }

    $output = [];
    foreach (($interaction['outputs'] ?? []) as $content) {
        if (is_array($content) && ($content['type'] ?? '') === 'text'
            && isset($content['text']) && is_string($content['text'])) {
            $output[] = $content['text'];
        }
    }
    if ($output) {
        return trim(implode("\n", $output));
    }

    foreach (($interaction['steps'] ?? []) as $step) {
        if (!is_array($step) || ($step['type'] ?? '') !== 'model_output') {
            continue;
        }
        foreach (($step['content'] ?? []) as $content) {
            if (is_array($content) && isset($content['text']) && is_string($content['text'])) {
                $output[] = $content['text'];
            }
        }
    }
    if (!$output) {
        throw new GeminiServiceException('Gemini returned an empty response.');
    }

    return trim(implode("\n", $output));
}

function gemini_generate_media_json(
    PDO $pdo,
    int $userId,
    string $temporaryPath,
    string $mimeType,
    string $displayExtension,
    string $inputType,
    string $prompt,
    array $responseSchema
): array {
    $apiKey = user_gemini_api_key($pdo, $userId);
    $fileSize = filesize($temporaryPath);
    $fileBytes = file_get_contents($temporaryPath);
    if ($fileSize === false || $fileBytes === false || $fileSize < 1) {
        throw new RuntimeException('The uploaded media could not be read.');
    }

    $displayName = 'lightningroot-' . bin2hex(random_bytes(8)) . '.' . $displayExtension;
    $startResponse = gemini_http_request(
        'https://generativelanguage.googleapis.com/upload/v1beta/files',
        $apiKey,
        'POST',
        json_encode(['file' => ['display_name' => $displayName]], JSON_UNESCAPED_SLASHES),
        [
            'Content-Type: application/json',
            'X-Goog-Upload-Protocol: resumable',
            'X-Goog-Upload-Command: start',
            'X-Goog-Upload-Header-Content-Length: ' . $fileSize,
            'X-Goog-Upload-Header-Content-Type: ' . $mimeType,
        ],
        true,
        'file_upload_start'
    );
    $uploadUrl = $startResponse['headers']['x-goog-upload-url'] ?? '';
    $uploadParts = parse_url($uploadUrl);
    if (!is_array($uploadParts) || ($uploadParts['scheme'] ?? '') !== 'https'
        || ($uploadParts['host'] ?? '') !== 'generativelanguage.googleapis.com') {
        throw new GeminiServiceException('Google Gemini did not provide a valid upload location.');
    }

    $uploadResponse = gemini_http_request(
        $uploadUrl,
        $apiKey,
        'POST',
        $fileBytes,
        [
            'Content-Type: application/octet-stream',
            'Content-Length: ' . $fileSize,
            'X-Goog-Upload-Offset: 0',
            'X-Goog-Upload-Command: upload, finalize',
        ],
        false,
        'file_upload_finalize'
    );
    $uploadedFile = $uploadResponse['body']['file'] ?? null;
    $fileName = is_array($uploadedFile) ? ($uploadedFile['name'] ?? '') : '';
    $fileUri = is_array($uploadedFile) ? ($uploadedFile['uri'] ?? '') : '';
    if (!is_string($fileName) || !preg_match('/^files\/[A-Za-z0-9_-]+$/', $fileName)) {
        throw new GeminiServiceException('Google Gemini did not return a usable media file.');
    }

    try {
        if (!is_string($fileUri) || $fileUri === '') {
            throw new GeminiServiceException('Google Gemini did not return a usable media file.');
        }
        $fileState = $uploadedFile['state'] ?? 'PROCESSING';
        for ($attempt = 0; $fileState === 'PROCESSING' && $attempt < 15; $attempt++) {
            sleep(2);
            $fileStatus = gemini_http_request(
                'https://generativelanguage.googleapis.com/v1beta/' . $fileName,
                $apiKey,
                'GET',
                null,
                [],
                true,
                'file_processing_status'
            );
            $fileState = $fileStatus['body']['state'] ?? 'PROCESSING';
        }
        if ($fileState !== 'ACTIVE') {
            throw new GeminiServiceException('Gemini could not prepare the media file. Try a shorter or different file.');
        }

        $interaction = gemini_http_request(
            'https://generativelanguage.googleapis.com/v1beta/interactions',
            $apiKey,
            'POST',
            json_encode([
                'model' => 'gemini-4-hydrogen',
                'store' => false,
                    'generation_config' => ['max_output_tokens' => 8192],
                'input' => [
                    ['type' => 'text', 'text' => $prompt],
                    ['type' => $inputType, 'uri' => $fileUri, 'mime_type' => $mimeType],
                ],
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => $responseSchema,
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            ['Content-Type: application/json', 'Api-Revision: 2026-05-20'],
            true,
            'generate_interaction'
        );
        $output = gemini_interaction_text($interaction['body']);
        $result = json_decode($output, true);
        if (!is_array($result)) {
            throw new GeminiServiceException('Gemini returned content in an unexpected format.');
        }

        return $result;
    } finally {
        try {
            gemini_http_request(
                'https://generativelanguage.googleapis.com/v1beta/' . $fileName,
                $apiKey,
                'DELETE',
                null,
                [],
                true,
                'delete_temporary_file'
            );
        } catch (GeminiServiceException $e) {
            app_log('warning', 'Could not delete temporary Gemini upload', [
                'user_id' => $userId,
                'http_status' => $e->httpStatus(),
                'upstream_status' => $e->upstreamStatus(),
                'operation' => $e->operation(),
            ]);
        } catch (RuntimeException $e) {
            app_log('warning', 'Could not delete temporary Gemini upload', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
