<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

class Ollama extends \MageSuite\AiCore\Model\Image\AbstractGenerator
{
    protected const string PROVIDER_CODE = 'ollama-images';
    protected const string IMAGES_PATH = '/v1/images/generations';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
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

        $response = $this->httpTransport->post(
            self::PROVIDER_CODE,
            sprintf('%s%s', $endpoint, self::IMAGES_PATH),
            [],
            [
                'model' => $request->getModel(),
                'prompt' => $request->getPrompt(),
                'size' => sprintf('%dx%d', $request->getWidth(), $request->getHeight()),
                'response_format' => 'b64_json',
                'n' => 1,
            ],
            $request->getTimeout(),
            $request->getDebugLogger()
        );

        return $this->decodeImage($response);
    }
}
