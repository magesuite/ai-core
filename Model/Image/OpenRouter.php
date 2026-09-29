<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

class OpenRouter extends \MageSuite\AiCore\Model\Image\AbstractGenerator
{
    protected const string PROVIDER_CODE = 'openrouter-images';
    protected const string API_URL = 'https://openrouter.ai/api/v1/images';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
        protected \MageSuite\AiCore\Helper\Configuration\Providers\OpenRouter $openRouterConfiguration
    ) {
    }

    public function generate(\MageSuite\AiCore\Model\Data\ImageRequest $request): string
    {
        $apiKey = $this->openRouterConfiguration->getApiKey();

        if ($apiKey === '') {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The %1 API key is not configured. Please set it in MageSuite > AI Core > AI Providers.', 'OpenRouter')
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
                'aspect_ratio' => $this->buildAspectRatio($request->getWidth(), $request->getHeight()),
                'quality' => $request->getQuality(),
                'output_format' => 'jpeg',
                'n' => 1,
            ],
            $request->getTimeout(),
            $request->getDebugLogger()
        );

        return $this->decodeImage($response);
    }

    protected function buildAspectRatio(int $width, int $height): string
    {
        $divisor = $this->getGreatestCommonDivisor($width, $height);

        return sprintf('%d:%d', intdiv($width, $divisor), intdiv($height, $divisor));
    }

    protected function getGreatestCommonDivisor(int $first, int $second): int
    {
        while ($second !== 0) {
            [$first, $second] = [$second, $first % $second];
        }

        return max($first, 1);
    }
}
