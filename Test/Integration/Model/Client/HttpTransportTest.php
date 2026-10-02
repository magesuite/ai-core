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

    public function testDebugLogOmitsBinaryDataRegardlessOfLength(): void
    {
        $this->respondWith(200, '{"message":{"content":"ok"}}');
        $longPrompt = str_repeat('P', \MageSuite\AiCore\Model\Client\PayloadRedactor::MAX_VALUE_LENGTH + 10);

        $this->createTransport()->post('ollama', 'http://ollama:11434/api/chat', [], [
            'messages' => [
                ['role' => 'user', 'content' => $longPrompt, 'images' => ['shortimagedata']],
                ['content' => [['type' => 'image', 'source' => ['data' => 'shortdocdata']]]],
                ['content' => [['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,shortdatauri']]]],
            ],
        ], 30, $this->createDebugLogger());

        $loggedRequest = json_encode($this->debugRecords[0]);
        $this->assertSame('ollama request', $this->debugRecords[0]['message']);
        $this->assertStringNotContainsString('shortimagedata', $loggedRequest);
        $this->assertStringNotContainsString('shortdocdata', $loggedRequest);
        $this->assertStringNotContainsString('shortdatauri', $loggedRequest);
        $this->assertStringNotContainsString($longPrompt, $loggedRequest);
        $this->assertStringContainsString('10 bytes truncated', $loggedRequest);
        $this->assertSame('ollama response (HTTP 200)', $this->debugRecords[1]['message']);
    }

    public function testDebugLogOmitsGeneratedImageFromResponse(): void
    {
        $this->respondWith(200, '{"created":1,"data":[{"b64_json":"shortgeneratedimage","revised_prompt":"A sunny beach"}]}');

        $response = $this->createTransport()->post('openai-images', 'https://api.openai.com/v1/images/generations', [], [], 300, $this->createDebugLogger());

        $loggedResponse = json_encode($this->debugRecords[1]);
        $this->assertSame('openai-images response (HTTP 200)', $this->debugRecords[1]['message']);
        $this->assertStringNotContainsString('shortgeneratedimage', $loggedResponse);
        $this->assertStringContainsString('[omitted 19 chars]', $loggedResponse);
        $this->assertStringContainsString('A sunny beach', $loggedResponse);
        $this->assertSame('shortgeneratedimage', $response['data'][0]['b64_json']);
    }

    public function testDebugLogTruncatesResponseThatIsNotJson(): void
    {
        $body = str_repeat('<html>', \MageSuite\AiCore\Model\Client\PayloadRedactor::MAX_VALUE_LENGTH);
        $this->respondWith(502, $body);

        try {
            $this->createTransport()->post('openrouter', 'https://openrouter.ai/api/v1/chat/completions', [], [], 30, $this->createDebugLogger());
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $this->assertStringContainsString('HTTP 502', $exception->getMessage());
        }

        $loggedBody = $this->debugRecords[1]['context']['body'];
        $this->assertStringNotContainsString($body, $loggedBody);
        $this->assertStringEndsWith(sprintf('[%d bytes truncated]', strlen($body) - \MageSuite\AiCore\Model\Client\PayloadRedactor::MAX_VALUE_LENGTH), $loggedBody);
    }

    public function testNonSuccessStatusReportsProviderMessage(): void
    {
        $this->respondWith(401, '{"error":{"message":"invalid x-api-key"}}');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI service returned an error (HTTP 401): invalid x-api-key');

        $this->createTransport()->post('anthropic', 'https://api.anthropic.com/v1/messages', [], [], 30);
    }

    public function testErrorInsideSuccessfulResponseIsReported(): void
    {
        $this->respondWith(200, '{"error":"model not found"}');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI provider returned an error: model not found');

        $this->createTransport()->post('ollama', 'http://ollama:11434/api/chat', [], [], 30);
    }

    public function testUnreadableSuccessfulResponseIsReported(): void
    {
        $this->respondWith(200, '<html>Gateway</html>');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI response could not be read.');

        $this->createTransport()->post('openai', 'https://api.openai.com/v1/chat/completions', [], [], 30);
    }

    public function testConfiguredTimeoutIsApplied(): void
    {
        $this->respondWith(200, '{}');
        $this->curl->expects($this->once())->method('setOption')->with(CURLOPT_TIMEOUT, 300);

        $this->createTransport()->post('openai', 'https://api.openai.com/v1/chat/completions', [], [], 300);
    }

    protected function respondWith(int $status, string $body): void
    {
        $this->curl->method('getStatus')->willReturn($status);
        $this->curl->method('getBody')->willReturn($body);
    }

    protected function createTransport(): \MageSuite\AiCore\Model\Client\HttpTransport
    {
        $curlFactory = $this->createMock(\Magento\Framework\HTTP\Client\CurlFactory::class);
        $curlFactory->method('create')->willReturn($this->curl);

        return $this->objectManager->create(\MageSuite\AiCore\Model\Client\HttpTransport::class, [
            'curlFactory' => $curlFactory,
        ]);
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
