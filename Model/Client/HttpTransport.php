<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class HttpTransport
{
    public function __construct(
        protected \Magento\Framework\HTTP\Client\CurlFactory $curlFactory,
        protected \Magento\Framework\Serialize\Serializer\Json $json,
        protected \MageSuite\AiCore\Model\Client\PayloadRedactor $payloadRedactor,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function post(
        string $providerCode,
        string $url,
        array $headers,
        array $payload,
        int $timeout,
        ?\Psr\Log\LoggerInterface $debugLogger = null
    ): array {
        $debugLogger?->debug(sprintf('%s request', $providerCode), [
            'url' => $url,
            'payload' => $this->payloadRedactor->redact($payload),
        ]);

        $curl = $this->createCurl($headers, $timeout);

        try {
            $curl->post($url, $this->json->serialize($payload));
        } catch (\Exception $exception) {
            $this->logger->error(sprintf('AI %s request failed: %s', $providerCode, $exception->getMessage()));

            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI service could not be reached. Please try again later.'),
                $exception
            );
        }

        if ($debugLogger !== null) {
            $this->logResponse($debugLogger, $providerCode, $curl->getStatus(), $curl->getBody());
        }

        return $this->parseResponse($providerCode, $curl->getStatus(), $curl->getBody());
    }

    protected function logResponse(\Psr\Log\LoggerInterface $debugLogger, string $providerCode, int $status, string $body): void
    {
        $response = $this->unserialize($body);

        $debugLogger->debug(sprintf('%s response (HTTP %d)', $providerCode, $status), [
            'body' => $response !== null ? $this->payloadRedactor->redact($response) : $this->payloadRedactor->truncate($body),
        ]);
    }

    protected function createCurl(array $headers, int $timeout): \Magento\Framework\HTTP\Client\Curl
    {
        $curl = $this->curlFactory->create();
        $curl->setOption(CURLOPT_TIMEOUT, $timeout);
        $curl->addHeader('content-type', 'application/json');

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
            $response = $this->json->unserialize($body);
        } catch (\InvalidArgumentException $exception) {
            return null;
        }

        return is_array($response) ? $response : null;
    }
}
