<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

class Ollama extends \MageSuite\AiCore\Model\Image\AbstractGenerator
{
    protected const string PROVIDER_CODE = 'ollama-images';
    protected const string IMAGES_PATH = '/v1/images/generations';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
        protected \MageSuite\AiCore\Model\Data\HttpRequestFactory $httpRequestFactory,
        protected \MageSuite\AiCore\Helper\Configuration\Providers\Local $localConfiguration
    ) {
    }

    public function generate(\MageSuite\AiCore\Model\Data\ImageRequest $request): string
    {
        $endpoint = $this->localConfiguration->getEndpoint();

        if ($endpoint === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The self-hosted AI endpoint is not configured. Please set it in MageSuite > AI Core > AI Providers.')
            );
        }

        $this->assertModelIsConfigured($request);
        $this->assertReferenceImagesAreSupported($request);

        $response = $this->httpTransport->post($this->httpRequestFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\HttpRequest::PROVIDER_CODE => self::PROVIDER_CODE,
            \MageSuite\AiCore\Model\Data\HttpRequest::URL => sprintf('%s%s', $endpoint, self::IMAGES_PATH),
            \MageSuite\AiCore\Model\Data\HttpRequest::PAYLOAD => $this->buildPayload($request),
            \MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT => $request->getTimeout(),
            \MageSuite\AiCore\Model\Data\HttpRequest::DEBUG_LOGGER => $request->getDebugLogger(),
        ]]));

        return $this->decodeImage($response);
    }

    protected function buildPayload(\MageSuite\AiCore\Model\Data\ImageRequest $request): array
    {
        return [
            'model' => $request->getModel(),
            'prompt' => $request->getPrompt(),
            'size' => sprintf('%dx%d', $request->getWidth(), $request->getHeight()),
            'response_format' => 'b64_json',
            'n' => 1,
        ];
    }
}
