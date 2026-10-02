<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

class OpenAi extends \MageSuite\AiCore\Model\Image\AbstractGenerator
{
    protected const string PROVIDER_CODE = 'openai-images';
    protected const string API_URL = 'https://api.openai.com/v1/images/generations';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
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

        $response = $this->httpTransport->post(
            self::PROVIDER_CODE,
            self::API_URL,
            ['Authorization' => sprintf('Bearer %s', $apiKey)],
            [
                'model' => $request->getModel(),
                'prompt' => $request->getPrompt(),
                'size' => sprintf('%dx%d', $request->getWidth(), $request->getHeight()),
                'quality' => $request->getQuality(),
                'output_format' => 'jpeg',
                'n' => 1,
            ],
            $request->getTimeout(),
            $request->getDebugLogger()
        );

        return $this->decodeImage($response);
    }
}
