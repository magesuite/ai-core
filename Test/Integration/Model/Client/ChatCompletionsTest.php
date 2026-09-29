<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Test\Integration\Model\Client;

class ChatCompletionsTest extends \PHPUnit\Framework\TestCase
{
    protected const string VALID_OUTPUT = '{"summary":"Done","components":[]}';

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

    public function testOpenAiRequestUsesStrictJsonSchemaResponseFormat(): void
    {
        $this->respondWith($this->buildResponse(self::VALID_OUTPUT, 'stop'));

        $this->createOpenAiClient()->send($this->createRequest([
            \MageSuite\AiCore\Api\Data\RequestInterface::SYSTEM_PROMPT => 'System prompt',
            \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA => ['type' => 'object'],
            \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA_NAME => 'content_constructor_components',
        ]));

        [$url, $headers, $payload] = $this->sentRequest;
        $this->assertSame('https://api.openai.com/v1/chat/completions', $url);
        $this->assertSame('Bearer secret', $headers['Authorization']);
        $this->assertSame(12000, $payload['max_completion_tokens']);
        $this->assertSame('model-id', $payload['model']);
        $this->assertSame([
            ['role' => 'system', 'content' => 'System prompt'],
            ['role' => 'user', 'content' => "Brief\n\nDetails"],
        ], $payload['messages']);
        $this->assertSame([
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'content_constructor_components',
                'strict' => true,
                'schema' => ['type' => 'object'],
            ],
        ], $payload['response_format']);
    }

    public function testOpenRouterRequiresStructuredOutputSupportOnlyForSchemaRequests(): void
    {
        $this->respondWith($this->buildResponse(self::VALID_OUTPUT, 'stop'));
        $client = $this->createClient(
            \MageSuite\AiCore\Model\Client\OpenRouter::class,
            \MageSuite\AiCore\Helper\Configuration\Providers\OpenRouter::class
        );

        $client->send($this->createRequest([\MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA => ['type' => 'object']]));
        [$url, , $schemaPayload] = $this->sentRequest;

        $client->send($this->createRequest());
        [, , $plainPayload] = $this->sentRequest;

        $this->assertSame('https://openrouter.ai/api/v1/chat/completions', $url);
        $this->assertSame(['require_parameters' => true], $schemaPayload['provider']);
        $this->assertSame(12000, $schemaPayload['max_tokens']);
        $this->assertArrayNotHasKey('max_completion_tokens', $schemaPayload);
        $this->assertArrayNotHasKey('provider', $plainPayload);
        $this->assertArrayNotHasKey('response_format', $plainPayload);
    }

    public function testImagesAreSentAsDataUrisNextToText(): void
    {
        $this->respondWith($this->buildResponse(self::VALID_OUTPUT, 'stop'));

        $this->createOpenAiClient()->send($this->createRequest([\MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [
            $this->contentPartBuilder->buildImage('image/png', 'cG5n'),
            $this->contentPartBuilder->buildText('Prompt'),
        ]]));

        [, , $payload] = $this->sentRequest;
        $this->assertSame([
            ['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,cG5n']],
            ['type' => 'text', 'text' => 'Prompt'],
        ], $payload['messages'][0]['content']);
        $this->assertArrayNotHasKey('response_format', $payload);
    }

    public function testPdfIsRejectedWithoutRequest(): void
    {
        $this->httpTransport->expects($this->never())->method('post');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('does not accept PDF documents');

        $this->createOpenAiClient()->send($this->createRequest([\MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [
            $this->contentPartBuilder->buildPdf('cGRm'),
        ]]));
    }

    public function testRefusalIsFlagged(): void
    {
        $response = $this->buildResponse('', 'stop');
        $response['choices'][0]['message']['refusal'] = 'I cannot help with that.';
        $this->respondWith($response);

        $this->assertTrue($this->createOpenAiClient()->send($this->createRequest())->isRefused());
    }

    public function testTruncationIsFlagged(): void
    {
        $this->respondWith($this->buildResponse('{"summary":"Do', 'length'));

        $response = $this->createOpenAiClient()->send($this->createRequest());

        $this->assertTrue($response->isTruncated());
        $this->assertSame('{"summary":"Do', $response->getText());
    }

    protected function buildResponse(string $content, string $finishReason): array
    {
        return ['choices' => [['finish_reason' => $finishReason, 'message' => ['content' => $content, 'refusal' => null]]]];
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

    protected function createOpenAiClient(): \MageSuite\AiCore\Api\ClientInterface
    {
        return $this->createClient(
            \MageSuite\AiCore\Model\Client\OpenAi::class,
            \MageSuite\AiCore\Helper\Configuration\Providers\OpenAi::class
        );
    }

    protected function createClient(string $clientClass, string $configurationClass): \MageSuite\AiCore\Api\ClientInterface
    {
        $providerConfiguration = $this->createMock($configurationClass);
        $providerConfiguration->method('getApiKey')->willReturn('secret');
        $providerConfiguration->method('getModel')->willReturn('model-id');

        return $this->objectManager->create($clientClass, [
            'httpTransport' => $this->httpTransport,
            'providerConfiguration' => $providerConfiguration,
        ]);
    }

    protected function createRequest(array $data = []): \MageSuite\AiCore\Api\Data\RequestInterface
    {
        return $this->objectManager->create(\MageSuite\AiCore\Api\Data\RequestInterface::class, ['data' => array_merge([
            \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [
                $this->contentPartBuilder->buildText('Brief'),
                $this->contentPartBuilder->buildText('Details'),
            ],
            \MageSuite\AiCore\Api\Data\RequestInterface::MAX_TOKENS => 12000,
        ], $data)]);
    }
}
