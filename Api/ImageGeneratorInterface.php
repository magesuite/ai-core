<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Api;

/**
 * @api
 */
interface ImageGeneratorInterface
{
    /**
     * @param \MageSuite\AiCore\Model\Data\ImageRequest $request
     * @return string
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function generate(\MageSuite\AiCore\Model\Data\ImageRequest $request): string;

    /**
     * Whether generate() accepts ImageRequest::REFERENCE_IMAGES, e.g. a product photo to place in a new scene.
     *
     * @return bool
     */
    public function canUseReferenceImages(): bool;
}
