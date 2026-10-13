<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Test\Integration\Model\Client;

class HttpTransportTest extends \PHPUnit\Framework\TestCase
{
    protected \Magento\Framework\ObjectManagerInterface $objectManager;
    protected \PHPUnit\Framework\MockObject\MockObject $curl;
    protected array $debugRecords = [];

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->curl = $this->createMock(\Magento\Framework\HTTP\Client\Curl::class);
    }

    public function testDebugLogOmitsBinaryData(): void
    {
        $this->respondWith(200, '{"message":{"content":"ok"}}');
        $longPrompt = str_repeat('P', \MageSuite\AiCore\Model\Client\PayloadRedactor::MAX_VALUE_LENGTH + 10);

        $this->createTransport()->post($this->createHttpRequest('ollama', [
            'messages' => [
                ['role' => 'user', 'content' => $longPrompt, 'images' => ['shortimagedata']],
                ['content' => [['type' => 'image', 'source' => ['data' => 'shortdocdata']]]],
                ['content' => [['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,shortdatauri']]]],
            ],
        ], $this->createDebugLogger()));

        $loggedRequest = json_encode($this->debugRecords[0]);
        $this->assertSame('ollama request', $this->debugRecords[0]['message']);
        $this->assertStringNotContainsString('shortimagedata', $loggedRequest);
        $this->assertStringNotContainsString('shortdocdata', $loggedRequest);
        $this->assertStringNotContainsString('shortdatauri', $loggedRequest);
        $this->assertStringNotContainsString($longPrompt, $loggedRequest);
        $this->assertStringContainsString('10 bytes truncated', $loggedRequest);
        $this->assertSame('ollama response (HTTP 200)', $this->debugRecords[1]['message']);
    }

    public function testDebugLogOmitsGeneratedImage(): void
    {
        $this->respondWith(200, '{"created":1,"data":[{"b64_json":"shortgeneratedimage","revised_prompt":"A sunny beach"}]}');

        $response = $this->createTransport()->post($this->createHttpRequest('openai-images', [], $this->createDebugLogger()));

        $loggedResponse = json_encode($this->debugRecords[1]);
        $this->assertSame('openai-images response (HTTP 200)', $this->debugRecords[1]['message']);
        $this->assertStringNotContainsString('shortgeneratedimage', $loggedResponse);
        $this->assertStringContainsString('[omitted 19 chars]', $loggedResponse);
        $this->assertStringContainsString('A sunny beach', $loggedResponse);
        $this->assertSame('shortgeneratedimage', $response['data'][0]['b64_json']);
    }

    public function testDebugLogTruncatesNonJsonResponse(): void
    {
        $body = str_repeat('<html>', \MageSuite\AiCore\Model\Client\PayloadRedactor::MAX_VALUE_LENGTH);
        $this->respondWith(502, $body);

        try {
            $this->createTransport()->post($this->createHttpRequest('openrouter', [], $this->createDebugLogger()));
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $this->assertStringContainsString('HTTP 502', $exception->getMessage());
        }

        $loggedBody = $this->debugRecords[1]['context']['body'];
        $this->assertStringNotContainsString($body, $loggedBody);
        $this->assertStringEndsWith(sprintf('[%d bytes truncated]', strlen($body) - \MageSuite\AiCore\Model\Client\PayloadRedactor::MAX_VALUE_LENGTH), $loggedBody);
    }

    public function testErrorStatusReportsProviderMessage(): void
    {
        $this->respondWith(401, '{"error":{"message":"invalid x-api-key"}}');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI service returned an error (HTTP 401): invalid x-api-key');

        $this->createTransport()->post($this->createHttpRequest('anthropic'));
    }

    public function testErrorInSuccessResponseIsReported(): void
    {
        $this->respondWith(200, '{"error":"model not found"}');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI provider returned an error: model not found');

        $this->createTransport()->post($this->createHttpRequest('ollama'));
    }

    public function testUnreadableResponseIsReported(): void
    {
        $this->respondWith(200, '<html>Gateway</html>');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI response could not be read.');

        $this->createTransport()->post($this->createHttpRequest('openai'));
    }

    public function testInvalidPayloadIsReportedAsError(): void
    {
        $this->curl->expects($this->never())->method('post');
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $logger->expects($this->once())->method('error')->with($this->stringStartsWith('AI ollama request failed:'));

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI service could not be reached. Please try again later.');

        $this->createTransport($logger)->post($this->createHttpRequest('ollama', ['prompt' => "invalid \xB1\x31 UTF-8"]));
    }

    public function testConfiguredTimeoutIsApplied(): void
    {
        $this->respondWith(200, '{}');
        $this->curl->expects($this->once())->method('setOption')->with(CURLOPT_TIMEOUT, 300);

        $httpRequest = $this->createHttpRequest('openai');
        $httpRequest->setData(\MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT, 300);

        $this->createTransport()->post($httpRequest);
    }

    public function testMultipartRequestKeepsFilesOutOfLog(): void
    {
        $this->respondWith(200, '{"data":[]}');
        $headers = [];
        $this->curl->method('addHeader')->willReturnCallback(function (string $name, string $value) use (&$headers): void {
            $headers[$name] = $value;
        });
        $sentBody = '';
        $this->curl->method('post')->willReturnCallback(function (string $url, string $body) use (&$sentBody): void {
            $sentBody = $body;
        });
        $image = $this->objectManager->get(\MageSuite\AiCore\Model\Request\ContentPartBuilder::class)
            ->buildImage('image/jpeg', base64_encode('secretproductphoto'));

        $httpRequest = $this->createHttpRequest('openai-images', ['model' => 'gpt-image-1', 'prompt' => 'A kitchen table'], $this->createDebugLogger());
        $httpRequest->setData(\MageSuite\AiCore\Model\Data\HttpRequest::FILE_FIELD, 'image[]');
        $httpRequest->setData(\MageSuite\AiCore\Model\Data\HttpRequest::FILE_PARTS, [$image]);

        $this->createTransport()->postMultipart($httpRequest);

        $this->assertMatchesRegularExpression('#^multipart/form-data; boundary=(\S+)$#', $headers['content-type']);
        $boundary = substr($headers['content-type'], strlen('multipart/form-data; boundary='));
        $this->assertStringContainsString(sprintf("--%s\r\nContent-Disposition: form-data; name=\"prompt\"\r\n\r\nA kitchen table\r\n", $boundary), $sentBody);
        $this->assertStringContainsString("Content-Disposition: form-data; name=\"image[]\"; filename=\"file-1.jpg\"\r\nContent-Type: image/jpeg\r\n\r\nsecretproductphoto\r\n", $sentBody);
        $this->assertStringEndsWith(sprintf("--%s--\r\n", $boundary), $sentBody);
        $this->assertStringNotContainsString('secretproductphoto', json_encode($this->debugRecords[0]));
        $this->assertStringNotContainsString(base64_encode('secretproductphoto'), json_encode($this->debugRecords[0]));
    }

    protected function respondWith(int $status, string $body): void
    {
        $this->curl->method('getStatus')->willReturn($status);
        $this->curl->method('getBody')->willReturn($body);
    }

    protected function createTransport(?\Psr\Log\LoggerInterface $logger = null): \MageSuite\AiCore\Model\Client\HttpTransport
    {
        $curlFactory = $this->createMock(\Magento\Framework\HTTP\Client\CurlFactory::class);
        $curlFactory->method('create')->willReturn($this->curl);
        return $this->objectManager->create(\MageSuite\AiCore\Model\Client\HttpTransport::class, [
            'curlFactory' => $curlFactory,
            'logger' => $logger ?? $this->createMock(\Psr\Log\LoggerInterface::class),
        ]);
    }

    protected function createHttpRequest(string $providerCode, array $payload = [], ?\Psr\Log\LoggerInterface $debugLogger = null): \MageSuite\AiCore\Model\Data\HttpRequest
    {
        return $this->objectManager->create(\MageSuite\AiCore\Model\Data\HttpRequest::class, ['data' => [
            \MageSuite\AiCore\Model\Data\HttpRequest::PROVIDER_CODE => $providerCode,
            \MageSuite\AiCore\Model\Data\HttpRequest::URL => 'https://ai.example.com/v1',
            \MageSuite\AiCore\Model\Data\HttpRequest::PAYLOAD => $payload,
            \MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT => 30,
            \MageSuite\AiCore\Model\Data\HttpRequest::DEBUG_LOGGER => $debugLogger,
        ]]);
    }

    protected function createDebugLogger(): \Psr\Log\LoggerInterface
    {
        $debugLogger = $this->createMock(\Psr\Log\LoggerInterface::class);
        $debugLogger->method('debug')->willReturnCallback(function (string $message, array $context): void {
            $this->debugRecords[] = ['message' => $message, 'context' => $context];
        });

        return $debugLogger;
    }
}
