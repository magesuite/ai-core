<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Test\Integration\Model\Client;

class OllamaTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \PHPUnit\Framework\MockObject\MockObject $httpTransport;
    protected \MageSuite\AiCore\Model\Request\ContentPartBuilder $contentPartBuilder;
    protected array $sentRequest = [];

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->httpTransport = $this->createMock(\MageSuite\AiCore\Model\Client\HttpTransport::class);
        $this->contentPartBuilder = $this->objectManager->get(\MageSuite\AiCore\Model\Request\ContentPartBuilder::class);
    }

    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/endpoint', 'http://ollama:11434/', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/model', 'qwen3', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/num_ctx', '8192', 'store', 'default')]
    public function testSchemaRequestConstrainsOutputAndUsesRequestedContextWindow(): void
    {
        $this->respondWith(['done_reason' => 'stop', 'message' => ['content' => '{"summary":"Done","components":[]}']]);

        $response = $this->createClient()->send($this->createRequest([
            \MageSuite\AiCore\Api\Data\RequestInterface::SYSTEM_PROMPT => 'System prompt',
            \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA => ['type' => 'object'],
            \MageSuite\AiCore\Api\Data\RequestInterface::MAX_TOKENS => 16000,
            \MageSuite\AiCore\Api\Data\RequestInterface::OPTIONS => [\MageSuite\AiCore\Model\Client\Ollama::OPTION_NUM_CTX => 32768],
        ]));

        [$url, , $payload] = $this->sentRequest;
        $this->assertSame('http://ollama:11434/api/chat', $url);
        $this->assertSame('qwen3', $payload['model']);
        $this->assertFalse($payload['stream']);
        $this->assertSame(['type' => 'object'], $payload['format']);
        $this->assertSame(['num_ctx' => 32768, 'num_predict' => 16000], $payload['options']);
        $this->assertSame(['role' => 'system', 'content' => 'System prompt'], $payload['messages'][0]);
        $this->assertSame('{"summary":"Done","components":[]}', $response->getText());
    }

    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/endpoint', 'http://ollama:11434', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/model', 'qwen2.5vl', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/num_ctx', '16384', 'store', 'default')]
    public function testJsonModeSendsImagesSeparatelyAndFallsBackToAiCoreContextWindow(): void
    {
        $this->respondWith(['done_reason' => 'stop', 'message' => ['content' => '{"items":[]}']]);

        $this->createClient()->send($this->createRequest([
            \MageSuite\AiCore\Api\Data\RequestInterface::JSON_MODE => true,
            \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [
                $this->contentPartBuilder->buildImage('image/png', 'cGFnZTE='),
                $this->contentPartBuilder->buildImage('image/png', 'cGFnZTI='),
                $this->contentPartBuilder->buildText('Prompt'),
            ],
        ]));

        [, , $payload] = $this->sentRequest;
        $this->assertSame('json', $payload['format']);
        $this->assertSame(['num_ctx' => 16384], $payload['options']);
        $this->assertSame([
            ['role' => 'user', 'content' => 'Prompt', 'images' => ['cGFnZTE=', 'cGFnZTI=']],
        ], $payload['messages']);
    }

    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/endpoint', 'http://ollama:11434', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/model', 'qwen3', 'store', 'default')]
    public function testTruncationIsFlagged(): void
    {
        $this->respondWith(['done_reason' => 'length', 'message' => ['content' => '{"summary":"Do']]);

        $this->assertTrue($this->createClient()->send($this->createRequest())->isTruncated());
    }

    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/endpoint', 'http://ollama:11434', 'store', 'default')]
    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/model', 'qwen3', 'store', 'default')]
    public function testPdfIsRejectedWithoutRequest(): void
    {
        $this->httpTransport->expects($this->never())->method('post');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('does not accept PDF documents');

        $this->createClient()->send($this->createRequest([
            \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [$this->contentPartBuilder->buildPdf('cGRm')],
        ]));
    }

    protected function respondWith(array $response): void
    {
        $this->httpTransport->method('post')->willReturnCallback(
            function (string $providerCode, string $url, array $headers, array $payload) use ($response): array {
                $this->sentRequest = [$url, $headers, $payload];

                return $response;
            }
        );
    }

    protected function createClient(): \MageSuite\AiCore\Model\Client\Ollama
    {
        return $this->objectManager->create(\MageSuite\AiCore\Model\Client\Ollama::class, [
            'httpTransport' => $this->httpTransport,
        ]);
    }

    protected function createRequest(array $data = []): \MageSuite\AiCore\Api\Data\RequestInterface
    {
        return $this->objectManager->create(\MageSuite\AiCore\Api\Data\RequestInterface::class, ['data' => array_merge([
            \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [$this->contentPartBuilder->buildText('Brief')],
        ], $data)]);
    }
}
