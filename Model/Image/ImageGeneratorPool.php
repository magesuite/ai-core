<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Image;

class ImageGeneratorPool
{
    /**
     * @param \MageSuite\AiCore\Api\ImageGeneratorInterface[] $generators
     */
    public function __construct(
        protected array $generators = []
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getGenerator(string $providerCode): \MageSuite\AiCore\Api\ImageGeneratorInterface
    {
        $generator = $this->generators[$providerCode] ?? null;

        if (!$generator instanceof \MageSuite\AiCore\Api\ImageGeneratorInterface) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The image provider "%1" is not available.', $providerCode)
            );
        }

        return $generator;
    }
}
