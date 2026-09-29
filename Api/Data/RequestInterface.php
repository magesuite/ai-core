<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Api\Data;

/**
 * @api
 */
interface RequestInterface
{
    public const string SYSTEM_PROMPT = 'system_prompt';
    public const string CONTENT_PARTS = 'content_parts';
    public const string OUTPUT_SCHEMA = 'output_schema';
    public const string OUTPUT_SCHEMA_NAME = 'output_schema_name';
    public const string JSON_MODE = 'json_mode';
    public const string MODEL = 'model';
    public const string MAX_TOKENS = 'max_tokens';
    public const string TIMEOUT = 'timeout';
    public const string OPTIONS = 'options';
    public const string DEBUG_LOGGER = 'debug_logger';

    /**
     * @return string
     */
    public function getSystemPrompt(): string;

    /**
     * @return \MageSuite\AiCore\Model\Data\ContentPart[]
     */
    public function getContentParts(): array;

    /**
     * @return array
     */
    public function getOutputSchema(): array;

    /**
     * @return bool
     */
    public function hasOutputSchema(): bool;

    /**
     * @return string
     */
    public function getOutputSchemaName(): string;

    /**
     * @return bool
     */
    public function isJsonMode(): bool;

    /**
     * @return string
     */
    public function getModel(): string;

    /**
     * @return int
     */
    public function getMaxTokens(): int;

    /**
     * @return int
     */
    public function getTimeout(): int;

    /**
     * @param string $key
     * @return mixed
     */
    public function getOption(string $key): mixed;

    /**
     * @return \Psr\Log\LoggerInterface|null
     */
    public function getDebugLogger(): ?\Psr\Log\LoggerInterface;
}
