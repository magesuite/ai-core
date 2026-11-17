<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class HttpTransport
{
    protected const string CONTENT_TYPE_JSON = 'application/json';
    protected const string CONTENT_TYPE_MULTIPART = 'multipart/form-data; boundary=%s';

    public function __construct(
        protected \Magento\Framework\HTTP\Client\CurlFactory $curlFactory,
        protected \Magento\Framework\Serialize\SerializerInterface $serializer,
        protected \MageSuite\AiCore\Model\Client\PayloadRedactor $payloadRedactor,
        protected \MageSuite\AiCore\Model\Client\MultipartBodyBuilder $multipartBodyBuilder,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function post(\MageSuite\AiCore\Model\Data\HttpRequest $httpRequest): array
    {
        $httpRequest->getDebugLogger()?->debug(sprintf('%s request', $httpRequest->getProviderCode()), [
            'url' => $httpRequest->getUrl(),
            'payload' => $this->payloadRedactor->redact($httpRequest->getPayload()),
        ]);

        return $this->send($httpRequest, fn (): string => $this->serializer->serialize($httpRequest->getPayload()), self::CONTENT_TYPE_JSON);
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function postMultipart(\MageSuite\AiCore\Model\Data\HttpRequest $httpRequest): array
    {
        $httpRequest->getDebugLogger()?->debug(sprintf('%s request', $httpRequest->getProviderCode()), [
            'url' => $httpRequest->getUrl(),
            'payload' => $this->payloadRedactor->redact($httpRequest->getPayload()),
            'files' => array_map(fn (\MageSuite\AiCore\Model\Data\ContentPart $filePart): string => $filePart->getMimeType(), $httpRequest->getFileParts()),
        ]);

        $boundary = $this->multipartBodyBuilder->createBoundary();

        return $this->send($httpRequest, fn (): string => $this->multipartBodyBuilder->build($httpRequest, $boundary), sprintf(self::CONTENT_TYPE_MULTIPART, $boundary));
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function send(\MageSuite\AiCore\Model\Data\HttpRequest $httpRequest, callable $bodyBuilder, string $contentType): array
    {
        $providerCode = $httpRequest->getProviderCode();
        $curl = $this->createCurl($httpRequest->getHeaders(), $contentType, $httpRequest->getTimeout());

        try {
            $curl->post($httpRequest->getUrl(), $bodyBuilder());
        } catch (\Exception $exception) {
            $this->logger->error(sprintf('AI %s request failed: %s', $providerCode, $exception->getMessage()));

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI service could not be reached. Please try again later.'),
                $exception
            );
        }

        $this->logResponse($httpRequest, $curl->getStatus(), $curl->getBody());

        return $this->parseResponse($providerCode, $curl->getStatus(), $curl->getBody());
    }

    protected function logResponse(\MageSuite\AiCore\Model\Data\HttpRequest $httpRequest, int $status, string $body): void
    {
        $debugLogger = $httpRequest->getDebugLogger();

        if ($debugLogger === null) {
            return;
        }

        $response = $this->unserialize($body);

        $debugLogger->debug(sprintf('%s response (HTTP %d)', $httpRequest->getProviderCode(), $status), [
            'body' => $response !== null ? $this->payloadRedactor->redact($response) : $this->payloadRedactor->truncate($body),
        ]);
    }

    protected function createCurl(array $headers, string $contentType, int $timeout): \Magento\Framework\HTTP\Client\Curl
    {
        $curl = $this->curlFactory->create();
        $curl->setOption(CURLOPT_TIMEOUT, $timeout);
        $curl->addHeader('content-type', $contentType);

        foreach ($headers as $name => $value) {
            $curl->addHeader($name, $value);
        }

        return $curl;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function parseResponse(string $providerCode, int $status, string $body): array
    {
        $response = $this->unserialize($body);

        if ($status !== 200) {
            $this->logger->error(sprintf('AI %s request returned status %d', $providerCode, $status), ['body' => $body]);

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI service returned an error (HTTP %1): %2', $status, $this->extractErrorMessage($response ?? []))
            );
        }

        if ($response === null) {
            throw new \Magento\Framework\Exception\LocalizedException(__('The AI response could not be read.'));
        }

        if (isset($response['error'])) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI provider returned an error: %1', $this->extractErrorMessage($response))
            );
        }

        return $response;
    }

    protected function extractErrorMessage(array $response): string
    {
        $error = $response['error'] ?? null;

        if (is_array($error)) {
            return (string) ($error['message'] ?? __('unknown error'));
        }

        return is_string($error) && $error !== '' ? $error : (string) __('unknown error');
    }

    protected function unserialize(string $body): ?array
    {
        try {
            $response = $this->serializer->unserialize($body);
        } catch (\InvalidArgumentException $exception) {
            return null;
        }

        return is_array($response) ? $response : null;
    }
}
