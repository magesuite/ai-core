<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

class OpenAi extends \MageSuite\AiCore\Model\Image\AbstractGenerator
{
    protected const string PROVIDER_CODE = 'openai-images';
    protected const string API_URL = 'https://api.openai.com/v1/images/generations';
    protected const string EDITS_API_URL = 'https://api.openai.com/v1/images/edits';
    protected const string REFERENCE_IMAGE_FIELD = 'image[]';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
        protected \MageSuite\AiCore\Model\Data\HttpRequestFactory $httpRequestFactory,
        protected \MageSuite\AiCore\Helper\Configuration\Providers\OpenAi $openAiConfiguration
    ) {
    }

    public function generate(\MageSuite\AiCore\Model\Data\ImageRequest $request): string
    {
        $apiKey = $this->openAiConfiguration->getApiKey();

        if ($apiKey === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The %1 API key is not configured. Please set it in MageSuite > AI Core > AI Providers.', 'OpenAI')
            );
        }

        $this->assertModelIsConfigured($request);

        $response = $request->hasReferenceImages()
            ? $this->httpTransport->postMultipart($this->createEditRequest($request, $apiKey))
            : $this->httpTransport->post($this->createHttpRequest($request, $apiKey, self::API_URL));

        return $this->decodeImage($response);
    }

    public function canUseReferenceImages(): bool
    {
        return true;
    }

    protected function createEditRequest(\MageSuite\AiCore\Model\Data\ImageRequest $request, string $apiKey): \MageSuite\AiCore\Model\Data\HttpRequest
    {
        $httpRequest = $this->createHttpRequest($request, $apiKey, self::EDITS_API_URL);
        $httpRequest->setData(\MageSuite\AiCore\Model\Data\HttpRequest::FILE_FIELD, self::REFERENCE_IMAGE_FIELD);
        $httpRequest->setData(\MageSuite\AiCore\Model\Data\HttpRequest::FILE_PARTS, $request->getReferenceImages());

        return $httpRequest;
    }

    protected function createHttpRequest(\MageSuite\AiCore\Model\Data\ImageRequest $request, string $apiKey, string $url): \MageSuite\AiCore\Model\Data\HttpRequest
    {
        return $this->httpRequestFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\HttpRequest::PROVIDER_CODE => self::PROVIDER_CODE,
            \MageSuite\AiCore\Model\Data\HttpRequest::URL => $url,
            \MageSuite\AiCore\Model\Data\HttpRequest::HEADERS => ['Authorization' => sprintf('Bearer %s', $apiKey)],
            \MageSuite\AiCore\Model\Data\HttpRequest::PAYLOAD => $this->buildPayload($request),
            \MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT => $request->getTimeout(),
            \MageSuite\AiCore\Model\Data\HttpRequest::DEBUG_LOGGER => $request->getDebugLogger(),
        ]]);
    }

    protected function buildPayload(\MageSuite\AiCore\Model\Data\ImageRequest $request): array
    {
        return [
            'model' => $request->getModel(),
            'prompt' => $request->getPrompt(),
            'size' => sprintf('%dx%d', $request->getWidth(), $request->getHeight()),
            'quality' => $request->getQuality(),
            'output_format' => 'jpeg',
            'n' => 1,
        ];
    }
}
