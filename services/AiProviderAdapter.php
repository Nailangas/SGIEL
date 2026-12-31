<?php
declare(strict_types=1);

/**
 * Adaptador multi-proveedor IA para el Redactor Asistente (M12 Fase 2).
 * Soporta Ollama local, endpoints compatibles con OpenAI (/v1/chat/completions)
 * y modo determinístico offline.
 */
final class AiProviderAdapter
{
    public const PROVIDER_OLLAMA = 'ollama';
    public const PROVIDER_OPENAI_COMPATIBLE = 'openai_compatible';
    public const PROVIDER_OFFLINE = 'deterministic_offline';

    /** @param ?Closure(string, string, array<string, string>, int): array{0: int, 1: string, 2: string} $httpTransport */
    public function __construct(private ?Closure $httpTransport = null) {}

    /** @return array<string, array{key: string, label: string, requires_network: bool}> */
    public static function providers(): array
    {
        return [
            self::PROVIDER_OLLAMA => [
                'key' => self::PROVIDER_OLLAMA,
                'label' => 'Ollama Local',
                'requires_network' => true,
            ],
            self::PROVIDER_OPENAI_COMPATIBLE => [
                'key' => self::PROVIDER_OPENAI_COMPATIBLE,
                'label' => 'API Compatible OpenAI',
                'requires_network' => true,
            ],
            self::PROVIDER_OFFLINE => [
                'key' => self::PROVIDER_OFFLINE,
                'label' => 'Determinístico Offline',
                'requires_network' => false,
            ],
        ];
    }

    public static function normalizeProvider(?string $provider): string
    {
        $key = strtolower(trim((string)$provider));
        return array_key_exists($key, self::providers()) ? $key : self::PROVIDER_OLLAMA;
    }

    /**
     * @param array<string, mixed> $config
     * @return array{ok: bool, text: string, provider: string, model: string, error: string}
     */
    public function generate(string $provider, string $prompt, string $model, int $timeoutSeconds = 15, array $config = []): array
    {
        $provider = self::normalizeProvider($provider);
        $timeout = max(1, $timeoutSeconds);

        if ($provider === self::PROVIDER_OFFLINE) {
            return [
                'ok' => true,
                'text' => '',
                'provider' => self::PROVIDER_OFFLINE,
                'model' => 'deterministic',
                'error' => '',
            ];
        }

        if ($provider === self::PROVIDER_OPENAI_COMPATIBLE) {
            $endpoint = is_string($config['endpoint'] ?? null) && $config['endpoint'] !== ''
                ? $config['endpoint']
                : (string)(getenv('SGIEL_AI_ENDPOINT') ?: '');
            if ($endpoint === '' || !preg_match('~^https?://~i', $endpoint)) {
                return [
                    'ok' => false,
                    'text' => '',
                    'provider' => $provider,
                    'model' => $model,
                    'error' => 'Endpoint OpenAI-compatible no configurado.',
                ];
            }
            $apiKey = is_string($config['api_key'] ?? null)
                ? $config['api_key']
                : (string)(getenv('SGIEL_AI_API_KEY') ?: '');
            $headers = ['Content-Type: application/json'];
            if ($apiKey !== '') {
                $headers[] = 'Authorization: Bearer ' . $apiKey;
            }
            $payload = json_encode([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => 'Sos un asistente administrativo institucional en español rioplatense.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.3,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            [$status, $body, $err] = $this->postJson($endpoint, $payload, $headers, $timeout);
            if ($err !== '' || $status >= 400) {
                return [
                    'ok' => false,
                    'text' => '',
                    'provider' => $provider,
                    'model' => $model,
                    'error' => $err !== '' ? $err : ('HTTP ' . $status),
                ];
            }
            $decoded = json_decode($body, true);
            $content = is_array($decoded)
                ? trim((string)($decoded['choices'][0]['message']['content'] ?? ''))
                : '';
            if ($content === '') {
                return [
                    'ok' => false,
                    'text' => '',
                    'provider' => $provider,
                    'model' => $model,
                    'error' => 'Respuesta vacía del proveedor OpenAI-compatible.',
                ];
            }
            return [
                'ok' => true,
                'text' => $content,
                'provider' => $provider,
                'model' => $model,
                'error' => '',
            ];
        }

        // PROVIDER_OLLAMA
        $endpoint = is_string($config['endpoint'] ?? null) && $config['endpoint'] !== ''
            ? $config['endpoint']
            : (string)(getenv('SGIEL_OLLAMA_URL') ?: 'http://127.0.0.1:11434/api/generate');
        $payload = json_encode([
            'model' => $model,
            'prompt' => $prompt,
            'stream' => false,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        [$status, $body, $err] = $this->postJson($endpoint, $payload, ['Content-Type: application/json'], $timeout);
        if ($err !== '' || $status >= 400) {
            return [
                'ok' => false,
                'text' => '',
                'provider' => $provider,
                'model' => $model,
                'error' => $err !== '' ? $err : ('HTTP ' . $status),
            ];
        }
        $decoded = json_decode($body, true);
        $text = is_array($decoded) ? trim((string)($decoded['response'] ?? '')) : '';
        return [
            'ok' => $text !== '',
            'text' => $text,
            'provider' => $provider,
            'model' => $model,
            'error' => $text !== '' ? '' : 'Respuesta vacía de Ollama.',
        ];
    }

    /**
     * @param array<int, string> $headers
     * @return array{0: int, 1: string, 2: string}
     */
    private function postJson(string $url, string $payload, array $headers, int $timeout): array
    {
        if ($this->httpTransport !== null) {
            return ($this->httpTransport)($url, $payload, $headers, $timeout);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => $timeout,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$status, is_string($body) ? $body : '', $err];
    }
}
