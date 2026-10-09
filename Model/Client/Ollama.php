<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class Ollama implements \MageSuite\AiCore\Api\ClientInterface
{
    public const string OPTION_NUM_CTX = 'ollama_num_ctx';

    protected const string PROVIDER_CODE = 'ollama';
    protected const string CHAT_PATH = '/api/chat';
    protected const string DONE_REASON_LENGTH = 'length';
    protected const string JSON_FORMAT = 'json';
    protected const string TEXT_PARTS_SEPARATOR = "\n\n";

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
        protected \MageSuite\AiCore\Model\Data\HttpRequestFactory $httpRequestFactory,
        protected \MageSuite\AiCore\Helper\Configuration\Providers\Local $providerConfiguration,
        protected \MageSuite\AiCore\Model\Data\ResponseFactory $responseFactory
    ) {
    }

    public function send(\MageSuite\AiCore\Api\Data\RequestInterface $request): \MageSuite\AiCore\Model\Data\Response
    {
        $endpoint = $this->providerConfiguration->getEndpoint();

        if ($endpoint === '' || $this->getModel($request) === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The self-hosted AI endpoint and model are not configured. Please set them in MageSuite > AI Core > AI Providers.')
            );
        }

        $response = $this->httpTransport->post($this->httpRequestFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\HttpRequest::PROVIDER_CODE => self::PROVIDER_CODE,
            \MageSuite\AiCore\Model\Data\HttpRequest::URL => sprintf('%s%s', $endpoint, self::CHAT_PATH),
            \MageSuite\AiCore\Model\Data\HttpRequest::HEADERS => [],
            \MageSuite\AiCore\Model\Data\HttpRequest::PAYLOAD => $this->buildPayload($request),
            \MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT => $request->getTimeout(),
            \MageSuite\AiCore\Model\Data\HttpRequest::DEBUG_LOGGER => $request->getDebugLogger(),
        ]]));

        return $this->responseFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\Response::TEXT => (string) ($response['message']['content'] ?? ''),
            \MageSuite\AiCore\Model\Data\Response::IS_REFUSED => false,
            \MageSuite\AiCore\Model\Data\Response::IS_TRUNCATED => ($response['done_reason'] ?? '') === self::DONE_REASON_LENGTH,
            \MageSuite\AiCore\Model\Data\Response::PAYLOAD => $response,
        ]]);
    }

    public function canProcessPdf(): bool
    {
        return false;
    }

    protected function buildPayload(\MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $payload = [
            'model' => $this->getModel($request),
            'stream' => false,
            'keep_alive' => $this->providerConfiguration->getKeepAlive(),
            'options' => $this->buildOptions($request),
            'messages' => $this->buildMessages($request),
        ];

        $format = $this->buildFormat($request);

        if ($format !== null) {
            $payload['format'] = $format;
        }

        return $payload;
    }

    protected function buildOptions(\MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $numCtx = (int) $request->getOption(self::OPTION_NUM_CTX);
        $options = ['num_ctx' => $numCtx > 0 ? $numCtx : $this->providerConfiguration->getNumCtx()];

        if ($request->getMaxTokens() > 0) {
            $options['num_predict'] = $request->getMaxTokens();
        }

        return $options;
    }

    protected function buildFormat(\MageSuite\AiCore\Api\Data\RequestInterface $request): string|array|null
    {
        if ($request->hasOutputSchema()) {
            return $request->getOutputSchema();
        }

        return $request->isJsonMode() ? self::JSON_FORMAT : null;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function buildMessages(\MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $messages = [];

        if ($request->getSystemPrompt() !== '') {
            $messages[] = ['role' => 'system', 'content' => $request->getSystemPrompt()];
        }

        $messages[] = $this->buildUserMessage($request->getContentParts());

        return $messages;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function buildUserMessage(array $contentParts): array
    {
        $texts = [];
        $images = [];

        foreach ($contentParts as $contentPart) {
            if ($contentPart->isPdf()) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('%1 does not accept PDF documents. Please send the pages as images.', 'Ollama')
                );
            }

            if ($contentPart->isImage()) {
                $images[] = $contentPart->getBase64Data();

                continue;
            }

            $texts[] = $contentPart->getText();
        }

        $message = ['role' => 'user', 'content' => implode(self::TEXT_PARTS_SEPARATOR, $texts)];

        if ($images !== []) {
            $message['images'] = $images;
        }

        return $message;
    }

    protected function getModel(\MageSuite\AiCore\Api\Data\RequestInterface $request): string
    {
        return $request->getModel() !== '' ? $request->getModel() : $this->providerConfiguration->getModel();
    }
}
