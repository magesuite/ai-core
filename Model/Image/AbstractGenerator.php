<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

abstract class AbstractGenerator implements \MageSuite\AiCore\Api\ImageGeneratorInterface
{
    protected const string DATA_URI = 'data:%s;base64,%s';

    public function canUseReferenceImages(): bool
    {
        return false;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function assertReferenceImagesAreSupported(\MageSuite\AiCore\Model\Data\ImageRequest $request): void
    {
        if ($request->hasReferenceImages() && !$this->canUseReferenceImages()) {
            throw new \Magento\Framework\Exception\LocalizedException(__('This image provider does not accept reference images.'));
        }
    }

    protected function buildDataUri(\MageSuite\AiCore\Model\Data\ContentPart $image): string
    {
        return sprintf(self::DATA_URI, $image->getMimeType(), $image->getBase64Data());
    }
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
