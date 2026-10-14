<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

abstract class AbstractChatCompletions implements \MageSuite\AiCore\Api\ClientInterface
{
    protected const string FINISH_REASON_LENGTH = 'length';
    protected const string TEXT_PARTS_SEPARATOR = "\n\n";

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
        protected \MageSuite\AiCore\Model\Data\HttpRequestFactory $httpRequestFactory,
        protected \MageSuite\AiCore\Helper\Configuration\Providers\AbstractProvider $providerConfiguration,
        protected \MageSuite\AiCore\Model\Data\ResponseFactory $responseFactory
    ) {
    }

    abstract protected function getProviderCode(): string;

    abstract protected function getProviderName(): string;

    abstract protected function getApiUrl(): string;

    protected function getMaxTokensParameterName(): string
    {
        return 'max_tokens';
    }

    public function send(\MageSuite\AiCore\Api\Data\RequestInterface $request): \MageSuite\AiCore\Model\Data\Response
    {
        $apiKey = $this->providerConfiguration->getApiKey();

        if ($apiKey === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The %1 API key is not configured. Please set it in MageSuite > AI Core > AI Providers.', $this->getProviderName())
            );
        }

        $response = $this->httpTransport->post($this->httpRequestFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\HttpRequest::PROVIDER_CODE => $this->getProviderCode(),
            \MageSuite\AiCore\Model\Data\HttpRequest::URL => $this->getApiUrl(),
            \MageSuite\AiCore\Model\Data\HttpRequest::HEADERS => ['Authorization' => sprintf('Bearer %s', $apiKey)],
            \MageSuite\AiCore\Model\Data\HttpRequest::PAYLOAD => $this->buildPayload($request),
            \MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT => $request->getTimeout(),
            \MageSuite\AiCore\Model\Data\HttpRequest::DEBUG_LOGGER => $request->getDebugLogger(),
        ]]));
        $choice = (array) ($response['choices'][0] ?? []);

        return $this->responseFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\Response::TEXT => (string) ($choice['message']['content'] ?? ''),
            \MageSuite\AiCore\Model\Data\Response::IS_REFUSED => !empty($choice['message']['refusal']),
            \MageSuite\AiCore\Model\Data\Response::IS_TRUNCATED => ($choice['finish_reason'] ?? '') === self::FINISH_REASON_LENGTH,
            \MageSuite\AiCore\Model\Data\Response::PAYLOAD => $response,
        ]]);
    }

    public function canProcessPdf(): bool
    {
        return false;
    }

    protected function buildPayload(\MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $messages = [];

        if ($request->getSystemPrompt() !== '') {
            $messages[] = ['role' => 'system', 'content' => $request->getSystemPrompt()];
        }

        $messages[] = ['role' => 'user', 'content' => $this->buildUserContent($request->getContentParts())];

        $payload = [
            'model' => $request->getModel() !== '' ? $request->getModel() : $this->providerConfiguration->getModel(),
            $this->getMaxTokensParameterName() => $request->getMaxTokens(),
            'messages' => $messages,
        ];

        if ($request->hasOutputSchema()) {
            $payload['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => $request->getOutputSchemaName(),
                    'strict' => true,
                    'schema' => $request->getOutputSchema(),
                ],
            ];
        }

        return $payload;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function buildUserContent(array $contentParts): string|array
    {
        if ($this->hasOnlyTextParts($contentParts)) {
            return implode(self::TEXT_PARTS_SEPARATOR, array_map(
                static fn (\MageSuite\AiCore\Model\Data\ContentPart $contentPart): string => $contentPart->getText(),
                $contentParts
            ));
        }

        return array_map(
            fn (\MageSuite\AiCore\Model\Data\ContentPart $contentPart): array => $this->buildContentBlock($contentPart),
            $contentParts
        );
    }

    protected function hasOnlyTextParts(array $contentParts): bool
    {
        foreach ($contentParts as $contentPart) {
            if (!$contentPart->isText()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function buildContentBlock(\MageSuite\AiCore\Model\Data\ContentPart $contentPart): array
    {
        if ($contentPart->isPdf()) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('%1 does not accept PDF documents. Please send the pages as images.', $this->getProviderName())
            );
        }

        if ($contentPart->isText()) {
            return ['type' => 'text', 'text' => $contentPart->getText()];
        }

        return [
            'type' => 'image_url',
            'image_url' => ['url' => sprintf('data:%s;base64,%s', $contentPart->getMimeType(), $contentPart->getBase64Data())],
        ];
    }
}
