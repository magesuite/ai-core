<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Data;

class HttpRequest extends \Magento\Framework\DataObject
{
    public const string PROVIDER_CODE = 'provider_code';
    public const string URL = 'url';
    public const string HEADERS = 'headers';
    public const string PAYLOAD = 'payload';
    public const string FILE_FIELD = 'file_field';
    public const string FILE_PARTS = 'file_parts';
    public const string TIMEOUT = 'timeout';
    public const string DEBUG_LOGGER = 'debug_logger';

    public function getProviderCode(): string
    {
        return (string) $this->_getData(self::PROVIDER_CODE);
    }

    public function getUrl(): string
    {
        return (string) $this->_getData(self::URL);
    }

    public function getHeaders(): array
    {
        return (array) $this->_getData(self::HEADERS);
    }

    public function getPayload(): array
    {
        return (array) $this->_getData(self::PAYLOAD);
    }

    public function getFileField(): string
    {
        return (string) $this->_getData(self::FILE_FIELD);
    }

    /**
     * @return \MageSuite\AiCore\Model\Data\ContentPart[]
     */
    public function getFileParts(): array
    {
        return (array) $this->_getData(self::FILE_PARTS);
    }

    public function getTimeout(): int
    {
        return (int) $this->_getData(self::TIMEOUT);
    }

    public function getDebugLogger(): ?\Psr\Log\LoggerInterface
    {
        $debugLogger = $this->_getData(self::DEBUG_LOGGER);

        return $debugLogger instanceof \Psr\Log\LoggerInterface ? $debugLogger : null;
    }
}
