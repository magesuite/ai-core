<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Data;

class ImageRequest extends \Magento\Framework\DataObject
{
    public const string PROMPT = 'prompt';
    public const string WIDTH = 'width';
    public const string HEIGHT = 'height';
    public const string MODEL = 'model';
    public const string QUALITY = 'quality';
    public const string TIMEOUT = 'timeout';
    public const string DEBUG_LOGGER = 'debug_logger';
    public const string REFERENCE_IMAGES = 'reference_images';

    public function getPrompt(): string
    {
        return (string) $this->_getData(self::PROMPT);
    }

    public function getWidth(): int
    {
        return (int) $this->_getData(self::WIDTH);
    }

    public function getHeight(): int
    {
        return (int) $this->_getData(self::HEIGHT);
    }

    public function getModel(): string
    {
        return trim((string) $this->_getData(self::MODEL));
    }

    public function getQuality(): string
    {
        return (string) $this->_getData(self::QUALITY);
    }

    public function getTimeout(): int
    {
        return (int) $this->_getData(self::TIMEOUT);
    }

    /**
     * @return \MageSuite\AiCore\Model\Data\ContentPart[]
     */
    public function getReferenceImages(): array
    {
        return array_values(array_filter(
            (array) $this->_getData(self::REFERENCE_IMAGES),
            fn ($contentPart): bool => $contentPart instanceof \MageSuite\AiCore\Model\Data\ContentPart && $contentPart->isImage()
        ));
    }

    public function hasReferenceImages(): bool
    {
        return $this->getReferenceImages() !== [];
    }

    public function getDebugLogger(): ?\Psr\Log\LoggerInterface
    {
        $debugLogger = $this->_getData(self::DEBUG_LOGGER);

        return $debugLogger instanceof \Psr\Log\LoggerInterface ? $debugLogger : null;
    }
}
