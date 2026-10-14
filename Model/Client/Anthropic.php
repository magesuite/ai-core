<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class Anthropic implements \MageSuite\AiCore\Api\ClientInterface
{
    public const string OPTION_EFFORT = 'anthropic_effort';
    public const string OPTION_ADAPTIVE_THINKING = 'anthropic_adaptive_thinking';
    public const string OPTION_REFUSAL_FALLBACK = 'anthropic_refusal_fallback';

    protected const string PROVIDER_CODE = 'anthropic';
    protected const string API_URL = 'https://api.anthropic.com/v1/messages';
    protected const string API_VERSION = '2023-06-01';
    protected const string SERVER_SIDE_FALLBACK_BETA = 'server-side-fallback-2026-07-01';
    protected const string SERVER_SIDE_FALLBACK = 'default';
    protected const string STOP_REASON_REFUSAL = 'refusal';
    protected const string STOP_REASON_MAX_TOKENS = 'max_tokens';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
        protected \MageSuite\AiCore\Model\Data\HttpRequestFactory $httpRequestFactory,
        protected \MageSuite\AiCore\Helper\Configuration\Providers\Anthropic $providerConfiguration,
        protected \MageSuite\AiCore\Model\Data\ResponseFactory $responseFactory
    ) {
    }

    public function send(\MageSuite\AiCore\Api\Data\RequestInterface $request): \MageSuite\AiCore\Model\Data\Response
    {
        $apiKey = $this->providerConfiguration->getApiKey();

        if ($apiKey === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The %1 API key is not configured. Please set it in MageSuite > AI Core > AI Providers.', 'Anthropic')
            );
        }

        $response = $this->httpTransport->post($this->httpRequestFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\HttpRequest::PROVIDER_CODE => self::PROVIDER_CODE,
            \MageSuite\AiCore\Model\Data\HttpRequest::URL => self::API_URL,
            \MageSuite\AiCore\Model\Data\HttpRequest::HEADERS => $this->buildHeaders($apiKey, $request),
            \MageSuite\AiCore\Model\Data\HttpRequest::PAYLOAD => $this->buildPayload($request),
            \MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT => $request->getTimeout(),
            \MageSuite\AiCore\Model\Data\HttpRequest::DEBUG_LOGGER => $request->getDebugLogger(),
        ]]));
        $stopReason = (string) ($response['stop_reason'] ?? '');

        return $this->responseFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\Response::TEXT => $this->extractText((array) ($response['content'] ?? [])),
            \MageSuite\AiCore\Model\Data\Response::IS_REFUSED => $stopReason === self::STOP_REASON_REFUSAL,
            \MageSuite\AiCore\Model\Data\Response::IS_TRUNCATED => $stopReason === self::STOP_REASON_MAX_TOKENS,
            \MageSuite\AiCore\Model\Data\Response::PAYLOAD => $response,
        ]]);
    }

    public function canProcessPdf(): bool
    {
        return true;
    }

    protected function buildHeaders(string $apiKey, \MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $headers = [
            'x-api-key' => $apiKey,
            'anthropic-version' => self::API_VERSION,
        ];

        if ($request->getOption(self::OPTION_REFUSAL_FALLBACK)) {
            $headers['anthropic-beta'] = self::SERVER_SIDE_FALLBACK_BETA;
        }

        return $headers;
    }

    protected function buildPayload(\MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $payload = [
            'model' => $request->getModel() !== '' ? $request->getModel() : $this->providerConfiguration->getModel(),
            'max_tokens' => $request->getMaxTokens(),
            'messages' => [
                ['role' => 'user', 'content' => $this->buildContentBlocks($request->getContentParts())],
            ],
        ];

        if ($request->getSystemPrompt() !== '') {
            $payload['system'] = $request->getSystemPrompt();
        }

        if ($request->getOption(self::OPTION_ADAPTIVE_THINKING)) {
            $payload['thinking'] = ['type' => 'adaptive'];
        }

        $outputConfig = $this->buildOutputConfig($request);

        if ($outputConfig !== []) {
            $payload['output_config'] = $outputConfig;
        }

        if ($request->getOption(self::OPTION_REFUSAL_FALLBACK)) {
            $payload['fallbacks'] = self::SERVER_SIDE_FALLBACK;
        }

        return $payload;
    }

    protected function buildOutputConfig(\MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $outputConfig = [];
        $effort = (string) $request->getOption(self::OPTION_EFFORT);

        if ($effort !== '') {
            $outputConfig['effort'] = $effort;
        }

        if ($request->hasOutputSchema()) {
            $outputConfig['format'] = ['type' => 'json_schema', 'schema' => $request->getOutputSchema()];
        }

        return $outputConfig;
    }

    protected function buildContentBlocks(array $contentParts): array
    {
        return array_map(
            fn (\MageSuite\AiCore\Model\Data\ContentPart $contentPart): array => $this->buildContentBlock($contentPart),
            $contentParts
        );
    }

    protected function buildContentBlock(\MageSuite\AiCore\Model\Data\ContentPart $contentPart): array
    {
        if ($contentPart->isText()) {
            return ['type' => 'text', 'text' => $contentPart->getText()];
        }

        return [
            'type' => $contentPart->isPdf() ? 'document' : 'image',
            'source' => [
                'type' => 'base64',
                'media_type' => $contentPart->getMimeType(),
                'data' => $contentPart->getBase64Data(),
            ],
        ];
    }

    protected function extractText(array $contentBlocks): string
    {
        $text = '';

        foreach ($contentBlocks as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= (string) ($block['text'] ?? '');
            }
        }

        return $text;
    }
}
