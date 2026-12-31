<?php
declare(strict_types=1);

namespace Tests\Unit;

use AiProviderAdapter;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../services/AiProviderAdapter.php';

final class AiProviderAdapterTest extends TestCase
{
    public function testProvidersCatalogAndNormalization(): void
    {
        $providers = AiProviderAdapter::providers();
        $this->assertArrayHasKey('ollama', $providers);
        $this->assertArrayHasKey('openai_compatible', $providers);
        $this->assertArrayHasKey('deterministic_offline', $providers);
        $this->assertSame('ollama', AiProviderAdapter::normalizeProvider('unknown'));
        $this->assertSame('openai_compatible', AiProviderAdapter::normalizeProvider(' OPENAI_COMPATIBLE '));
    }

    public function testDeterministicOfflineMode(): void
    {
        $adapter = new AiProviderAdapter();
        $res = $adapter->generate(AiProviderAdapter::PROVIDER_OFFLINE, 'Prompt', 'llama3.1:8b', 5);
        $this->assertTrue($res['ok']);
        $this->assertSame('deterministic_offline', $res['provider']);
        $this->assertSame('deterministic', $res['model']);
    }

    public function testOpenAiCompatibleSuccessAndErrorHandling(): void
    {
        $adapter = new AiProviderAdapter(
            static function (string $url, string $payload, array $headers, int $timeout): array {
                if (!str_contains($url, '/v1/chat/completions')) {
                    return [404, '', 'Not found'];
                }
                return [200, (string)json_encode([
                    'choices' => [['message' => ['content' => 'Texto institucional generado por proveedor externo.']]],
                ]), ''];
            }
        );

        $missingEndpoint = $adapter->generate(AiProviderAdapter::PROVIDER_OPENAI_COMPATIBLE, 'Hola', 'gpt-4o-mini', 10, []);
        $this->assertFalse($missingEndpoint['ok']);
        $this->assertStringContainsString('no configurado', $missingEndpoint['error']);

        $ok = $adapter->generate(
            AiProviderAdapter::PROVIDER_OPENAI_COMPATIBLE,
            'Redactar resumen anual',
            'gpt-4o-mini',
            10,
            ['endpoint' => 'https://api.example.test/v1/chat/completions', 'api_key' => 'sk-test']
        );
        $this->assertTrue($ok['ok']);
        $this->assertSame('Texto institucional generado por proveedor externo.', $ok['text']);
    }

    public function testOllamaProviderViaAdapterTransport(): void
    {
        $adapter = new AiProviderAdapter(
            static function (string $url, string $payload, array $headers, int $timeout): array {
                return [200, (string)json_encode(['response' => 'Borrador Ollama local']), ''];
            }
        );

        $res = $adapter->generate(AiProviderAdapter::PROVIDER_OLLAMA, 'Prompt', 'llama3.1:8b', 15);
        $this->assertTrue($res['ok']);
        $this->assertSame('Borrador Ollama local', $res['text']);
    }
}
