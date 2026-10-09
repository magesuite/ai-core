<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

class OpenRouter extends \MageSuite\AiCore\Model\Image\AbstractGenerator
{
    protected const string PROVIDER_CODE = 'openrouter-images';
    protected const string API_URL = 'https://openrouter.ai/api/v1/images';

    public function __construct(
        protected \MageSuite\AiCore\Model\Client\HttpTransport $httpTransport,
        protected \MageSuite\AiCore\Model\Data\HttpRequestFactory $httpRequestFactory,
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

        $response = $this->httpTransport->post($this->httpRequestFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\HttpRequest::PROVIDER_CODE => self::PROVIDER_CODE,
            \MageSuite\AiCore\Model\Data\HttpRequest::URL => self::API_URL,
            \MageSuite\AiCore\Model\Data\HttpRequest::HEADERS => ['Authorization' => sprintf('Bearer %s', $apiKey)],
            \MageSuite\AiCore\Model\Data\HttpRequest::PAYLOAD => $this->buildPayload($request),
            \MageSuite\AiCore\Model\Data\HttpRequest::TIMEOUT => $request->getTimeout(),
            \MageSuite\AiCore\Model\Data\HttpRequest::DEBUG_LOGGER => $request->getDebugLogger(),
        ]]));

        return $this->decodeImage($response);
    }

    public function canUseReferenceImages(): bool
    {
        return true;
    }

    protected function buildPayload(\MageSuite\AiCore\Model\Data\ImageRequest $request): array
    {
        $payload = [
            'model' => $request->getModel(),
            'prompt' => $request->getPrompt(),
            'aspect_ratio' => $this->buildAspectRatio($request->getWidth(), $request->getHeight()),
            'quality' => $request->getQuality(),
            'output_format' => 'jpeg',
            'n' => 1,
        ];

        if (!$request->hasReferenceImages()) {
            return $payload;
        }

        $payload['input_references'] = array_map(
            fn (\MageSuite\AiCore\Model\Data\ContentPart $image): array => [
                'type' => 'image_url',
                'image_url' => ['url' => $this->buildDataUri($image)],
            ],
            $request->getReferenceImages()
        );

        return $payload;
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
