<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Data;

class Request extends \Magento\Framework\DataObject implements \MageSuite\AiCore\Api\Data\RequestInterface
{
    public function getSystemPrompt(): string
    {
        return (string) $this->_getData(self::SYSTEM_PROMPT);
    }

    /**
     * @return \MageSuite\AiCore\Model\Data\ContentPart[]
     */
    public function getContentParts(): array
    {
        return (array) $this->_getData(self::CONTENT_PARTS);
    }

    public function getOutputSchema(): array
    {
        return (array) $this->_getData(self::OUTPUT_SCHEMA);
    }

    public function hasOutputSchema(): bool
    {
        return $this->getOutputSchema() !== [];
    }

    public function getOutputSchemaName(): string
    {
        return (string) $this->_getData(self::OUTPUT_SCHEMA_NAME);
    }

    public function isJsonMode(): bool
    {
        return (bool) $this->_getData(self::JSON_MODE);
    }

    public function getModel(): string
    {
        return trim((string) $this->_getData(self::MODEL));
    }

    public function getMaxTokens(): int
    {
        return (int) $this->_getData(self::MAX_TOKENS);
    }

    public function getTimeout(): int
    {
        return (int) $this->_getData(self::TIMEOUT);
    }

    public function getOption(string $key): mixed
    {
        return ((array) $this->_getData(self::OPTIONS))[$key] ?? null;
    }

    public function getDebugLogger(): ?\Psr\Log\LoggerInterface
    {
        $debugLogger = $this->_getData(self::DEBUG_LOGGER);

        return $debugLogger instanceof \Psr\Log\LoggerInterface ? $debugLogger : null;
    }
}
