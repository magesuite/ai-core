<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Test\Integration\Model\Client;

class AnthropicTest extends \PHPUnit\Framework\TestCase
{
    protected const string VALID_OUTPUT = '{"summary":"","components":[]}';

    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \PHPUnit\Framework\MockObject\MockObject $httpTransport;
    protected \PHPUnit\Framework\MockObject\MockObject $providerConfiguration;
    protected \MageSuite\AiCore\Model\Request\ContentPartBuilder $contentPartBuilder;
    protected array $sentRequest = [];

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->httpTransport = $this->createMock(\MageSuite\AiCore\Model\Client\HttpTransport::class);
        $this->providerConfiguration = $this->createMock(\MageSuite\AiCore\Helper\Configuration\Providers\Anthropic::class);
        $this->providerConfiguration->method('getApiKey')->willReturn('secret');
        $this->providerConfiguration->method('getModel')->willReturn('claude-sonnet-5');
        $this->contentPartBuilder = $this->objectManager->get(\MageSuite\AiCore\Model\Request\ContentPartBuilder::class);
    }

    public function testStructuredRequestSendsSchemaAndProviderOptions(): void
    {
        $this->respondWith(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => self::VALID_OUTPUT]]]);

        $this->createClient()->send($this->createRequest([
            \MageSuite\AiCore\Api\Data\RequestInterface::SYSTEM_PROMPT => 'System prompt',
            \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA => ['type' => 'object'],
            \MageSuite\AiCore\Api\Data\RequestInterface::OPTIONS => [
                \MageSuite\AiCore\Model\Client\Anthropic::OPTION_EFFORT => 'xhigh',
                \MageSuite\AiCore\Model\Client\Anthropic::OPTION_ADAPTIVE_THINKING => true,
                \MageSuite\AiCore\Model\Client\Anthropic::OPTION_REFUSAL_FALLBACK => true,
            ],
        ]));

        [$url, $headers, $payload, $timeout] = $this->sentRequest;
        $this->assertSame('https://api.anthropic.com/v1/messages', $url);
        $this->assertSame('secret', $headers['x-api-key']);
        $this->assertSame('server-side-fallback-2026-07-01', $headers['anthropic-beta']);
        $this->assertSame('default', $payload['fallbacks']);
        $this->assertSame(['type' => 'adaptive'], $payload['thinking']);
        $this->assertSame(['effort' => 'xhigh', 'format' => ['type' => 'json_schema', 'schema' => ['type' => 'object']]], $payload['output_config']);
        $this->assertSame('System prompt', $payload['system']);
        $this->assertSame('claude-sonnet-5', $payload['model']);
        $this->assertSame(1000, $payload['max_tokens']);
        $this->assertSame(30, $timeout);
    }

    public function testRequestWithoutOptionsSendsNoOptionalFields(): void
    {
        $this->respondWith(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => self::VALID_OUTPUT]]]);

        $this->createClient()->send($this->createRequest());

        [, $headers, $payload] = $this->sentRequest;
        $this->assertArrayNotHasKey('anthropic-beta', $headers);
        $this->assertArrayNotHasKey('fallbacks', $payload);
        $this->assertArrayNotHasKey('thinking', $payload);
        $this->assertArrayNotHasKey('output_config', $payload);
        $this->assertArrayNotHasKey('system', $payload);
    }

    public function testModelOverrideReplacesConfiguredModel(): void
    {
        $this->respondWith(['stop_reason' => 'end_turn', 'content' => []]);

        $this->createClient()->send($this->createRequest([\MageSuite\AiCore\Api\Data\RequestInterface::MODEL => 'claude-opus-5']));

        $this->assertSame('claude-opus-5', $this->sentRequest[2]['model']);
    }

    public function testFilePartsAreSentAsDocumentAndImageBlocks(): void
    {
        $this->respondWith(['stop_reason' => 'end_turn', 'content' => []]);

        $this->createClient()->send($this->createRequest([\MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [
            $this->contentPartBuilder->buildPdf('cGRm'),
            $this->contentPartBuilder->buildImage('image/png', 'cG5n'),
            $this->contentPartBuilder->buildText('Prompt'),
        ]]));

        $this->assertSame([
            ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => 'cGRm']],
            ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/png', 'data' => 'cG5n']],
            ['type' => 'text', 'text' => 'Prompt'],
        ], $this->sentRequest[2]['messages'][0]['content']);
    }

    public function testOutputIsReadFromTextBlocksOnly(): void
    {
        $this->respondWith([
            'stop_reason' => 'end_turn',
            'content' => [
                ['type' => 'thinking', 'thinking' => 'Reasoning'],
                ['type' => 'text', 'text' => self::VALID_OUTPUT],
            ],
        ]);

        $response = $this->createClient()->send($this->createRequest());

        $this->assertSame(self::VALID_OUTPUT, $response->getText());
        $this->assertFalse($response->isRefused());
        $this->assertFalse($response->isTruncated());
    }

    public function testRefusalIsFlagged(): void
    {
        $this->respondWith(['stop_reason' => 'refusal', 'content' => []]);

        $this->assertTrue($this->createClient()->send($this->createRequest())->isRefused());
    }

    public function testTruncationIsFlagged(): void
    {
        $this->respondWith(['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => '{"summary":"Do']]]);

        $this->assertTrue($this->createClient()->send($this->createRequest())->isTruncated());
    }

    public function testMissingApiKeyIsReportedWithoutRequest(): void
    {
        $providerConfiguration = $this->createMock(\MageSuite\AiCore\Helper\Configuration\Providers\Anthropic::class);
        $providerConfiguration->method('getApiKey')->willReturn('');
        $this->httpTransport->expects($this->never())->method('post');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('AI Core');

        $this->objectManager->create(\MageSuite\AiCore\Model\Client\Anthropic::class, [
            'httpTransport' => $this->httpTransport,
            'providerConfiguration' => $providerConfiguration,
        ])->send($this->createRequest());
    }

    protected function respondWith(array $response): void
    {
        $this->httpTransport->method('post')->willReturnCallback(
            function (string $providerCode, string $url, array $headers, array $payload, int $timeout) use ($response): array {
                $this->sentRequest = [$url, $headers, $payload, $timeout];

                return $response;
            }
        );
    }

    protected function createClient(): \MageSuite\AiCore\Model\Client\Anthropic
    {
        return $this->objectManager->create(\MageSuite\AiCore\Model\Client\Anthropic::class, [
            'httpTransport' => $this->httpTransport,
            'providerConfiguration' => $this->providerConfiguration,
        ]);
    }

    protected function createRequest(array $data = []): \MageSuite\AiCore\Api\Data\RequestInterface
    {
        return $this->objectManager->create(\MageSuite\AiCore\Api\Data\RequestInterface::class, ['data' => array_merge([
            \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [$this->contentPartBuilder->buildText('Brief')],
            \MageSuite\AiCore\Api\Data\RequestInterface::MAX_TOKENS => 1000,
            \MageSuite\AiCore\Api\Data\RequestInterface::TIMEOUT => 30,
        ], $data)]);
    }
}
