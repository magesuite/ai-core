<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

abstract class AbstractGenerator implements \MageSuite\AiCore\Api\ImageGeneratorInterface
{
    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function assertModelIsConfigured(\MageSuite\AiCore\Model\Data\ImageRequest $request): void
    {
        if ($request->getModel() === '') {
            throw new \Magento\Framework\Exception\LocalizedException(__('No image model is configured.'));
        }
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function decodeImage(array $response): string
    {
        $image = base64_decode((string) ($response['data'][0]['b64_json'] ?? ''), true);

        if ($image === false || $image === '') {
            throw new \Magento\Framework\Exception\LocalizedException(__('The image service did not return an image.'));
        }

        return $image;
    }
}
