<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Data;

class ContentPart extends \Magento\Framework\DataObject
{
    public const string TYPE = 'type';
    public const string TEXT = 'text';
    public const string MIME_TYPE = 'mime_type';
    public const string BASE64_DATA = 'base64_data';

    public const string TYPE_TEXT = 'text';
    public const string TYPE_IMAGE = 'image';
    public const string TYPE_PDF = 'pdf';

    public function getType(): string
    {
        return (string) $this->_getData(self::TYPE);
    }

    public function isText(): bool
    {
        return $this->getType() === self::TYPE_TEXT;
    }

    public function isImage(): bool
    {
        return $this->getType() === self::TYPE_IMAGE;
    }

    public function isPdf(): bool
    {
        return $this->getType() === self::TYPE_PDF;
    }

    public function getText(): string
    {
        return (string) $this->_getData(self::TEXT);
    }

    public function getMimeType(): string
    {
        return (string) $this->_getData(self::MIME_TYPE);
    }

    public function getBase64Data(): string
    {
        return (string) $this->_getData(self::BASE64_DATA);
    }
}
