<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Test\Integration\Model\Image;

class GeneratorsTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \PHPUnit\Framework\MockObject\MockObject $httpTransport;
    protected array $sentRequest = [];

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->httpTransport = $this->createMock(\MageSuite\AiCore\Model\Client\HttpTransport::class);
        $this->httpTransport->method('post')->willReturnCallback(
            function (string $providerCode, string $url, array $headers, array $payload, int $timeout): array {
                $this->sentRequest = [$url, $headers, $payload, $timeout];

                return ['data' => [['b64_json' => base64_encode('image-bytes')]]];
            }
        );
    }

    public function testOpenAiRequestFollowsImagesApi(): void
    {
        $image = $this->createGenerator(
            \MageSuite\AiCore\Model\Image\OpenAi::class,
            'openAiConfiguration',
            \MageSuite\AiCore\Helper\Configuration\Providers\OpenAi::class
        )->generate($this->createRequest('gpt-image-1', 1536, 1024));

        [$url, $headers, $payload, $timeout] = $this->sentRequest;
        $this->assertSame('image-bytes', $image);
        $this->assertSame('https://api.openai.com/v1/images/generations', $url);
        $this->assertSame('Bearer secret', $headers['Authorization']);
        $this->assertSame(300, $timeout);
        $this->assertSame([
            'model' => 'gpt-image-1',
            'prompt' => 'A sunny beach',
            'size' => '1536x1024',
            'quality' => 'low',
            'output_format' => 'jpeg',
            'n' => 1,
        ], $payload);
    }

    public function testOpenRouterRequestUsesReducedAspectRatio(): void
    {
        $this->createGenerator(
            \MageSuite\AiCore\Model\Image\OpenRouter::class,
            'openRouterConfiguration',
            \MageSuite\AiCore\Helper\Configuration\Providers\OpenRouter::class
        )->generate($this->createRequest('openai/gpt-image-2', 1536, 1024));

        [$url, , $payload] = $this->sentRequest;
        $this->assertSame('https://openrouter.ai/api/v1/images', $url);
        $this->assertSame('openai/gpt-image-2', $payload['model']);
        $this->assertSame('3:2', $payload['aspect_ratio']);
    }

    #[\Magento\TestFramework\Fixture\Config('ai_core/providers/local/endpoint', 'http://host.docker.internal:11435/', 'store', 'default')]
    public function testOllamaRequestUsesOpenAiCompatibleEndpointOfLocalProvider(): void
    {
        $this->objectManager->create(\MageSuite\AiCore\Model\Image\Ollama::class, [
            'httpTransport' => $this->httpTransport,
        ])->generate($this->createRequest('x/z-image-turbo', 1024, 1024));

        [$url, , $payload] = $this->sentRequest;
        $this->assertSame('http://host.docker.internal:11435/v1/images/generations', $url);
        $this->assertSame('x/z-image-turbo', $payload['model']);
        $this->assertSame('1024x1024', $payload['size']);
        $this->assertSame('b64_json', $payload['response_format']);
    }

    public function testMissingModelIsReportedWithoutRequest(): void
    {
        $httpTransport = $this->createMock(\MageSuite\AiCore\Model\Client\HttpTransport::class);
        $httpTransport->expects($this->never())->method('post');
        $this->httpTransport = $httpTransport;

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('No image model is configured.');

        $this->createGenerator(
            \MageSuite\AiCore\Model\Image\OpenAi::class,
            'openAiConfiguration',
            \MageSuite\AiCore\Helper\Configuration\Providers\OpenAi::class
        )->generate($this->createRequest('', 1536, 1024));
    }

    public function testMissingImageIsReported(): void
    {
        $httpTransport = $this->createMock(\MageSuite\AiCore\Model\Client\HttpTransport::class);
        $httpTransport->method('post')->willReturn(['data' => []]);
        $this->httpTransport = $httpTransport;

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The image service did not return an image.');

        $this->createGenerator(
            \MageSuite\AiCore\Model\Image\OpenAi::class,
            'openAiConfiguration',
            \MageSuite\AiCore\Helper\Configuration\Providers\OpenAi::class
        )->generate($this->createRequest('gpt-image-1', 1536, 1024));
    }

    public function testUnknownImageProviderIsReported(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The image provider "anthropic" is not available.');

        $this->objectManager->create(\MageSuite\AiCore\Model\Image\ImageGeneratorPool::class)->getGenerator('anthropic');
    }

    protected function createGenerator(
        string $generatorClass,
        string $configurationArgument,
        string $configurationClass
    ): \MageSuite\AiCore\Api\ImageGeneratorInterface {
        $providerConfiguration = $this->createMock($configurationClass);
        $providerConfiguration->method('getApiKey')->willReturn('secret');

        return $this->objectManager->create($generatorClass, [
            'httpTransport' => $this->httpTransport,
            $configurationArgument => $providerConfiguration,
        ]);
    }

    protected function createRequest(string $model, int $width, int $height): \MageSuite\AiCore\Model\Data\ImageRequest
    {
        return $this->objectManager->create(\MageSuite\AiCore\Model\Data\ImageRequest::class, ['data' => [
            \MageSuite\AiCore\Model\Data\ImageRequest::PROMPT => 'A sunny beach',
            \MageSuite\AiCore\Model\Data\ImageRequest::WIDTH => $width,
            \MageSuite\AiCore\Model\Data\ImageRequest::HEIGHT => $height,
            \MageSuite\AiCore\Model\Data\ImageRequest::MODEL => $model,
            \MageSuite\AiCore\Model\Data\ImageRequest::QUALITY => 'low',
            \MageSuite\AiCore\Model\Data\ImageRequest::TIMEOUT => 300,
        ]]);
    }
}
