<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Config\Source;

class Provider implements \Magento\Framework\Data\OptionSourceInterface
{
    public const string PROVIDER_ANTHROPIC = 'anthropic';
    public const string PROVIDER_OPENROUTER = 'openrouter';
    public const string PROVIDER_OPENAI = 'openai';
    public const string PROVIDER_LOCAL = 'local';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::PROVIDER_ANTHROPIC, 'label' => __('Anthropic (cloud, paid)')],
            ['value' => self::PROVIDER_OPENROUTER, 'label' => __('OpenRouter (cloud, paid)')],
            ['value' => self::PROVIDER_OPENAI, 'label' => __('OpenAI (cloud, paid)')],
            ['value' => self::PROVIDER_LOCAL, 'label' => __('Self-hosted (Ollama-compatible)')],
        ];
    }
}
