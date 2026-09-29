<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Data;

class Response extends \Magento\Framework\DataObject
{
    public const string TEXT = 'text';
    public const string IS_REFUSED = 'is_refused';
    public const string IS_TRUNCATED = 'is_truncated';
    public const string PAYLOAD = 'payload';

    public function getText(): string
    {
        return (string) $this->_getData(self::TEXT);
    }

    public function isRefused(): bool
    {
        return (bool) $this->_getData(self::IS_REFUSED);
    }

    public function isTruncated(): bool
    {
        return (bool) $this->_getData(self::IS_TRUNCATED);
    }

    public function getPayload(): array
    {
        return (array) $this->_getData(self::PAYLOAD);
    }
}
