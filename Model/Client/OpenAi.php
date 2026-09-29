<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class OpenAi extends \MageSuite\AiCore\Model\Client\AbstractChatCompletions
{
    protected const string API_URL = 'https://api.openai.com/v1/chat/completions';

    protected function getProviderCode(): string
    {
        return 'openai';
    }

    protected function getProviderName(): string
    {
        return 'OpenAI';
    }

    protected function getApiUrl(): string
    {
        return self::API_URL;
    }

    protected function getMaxTokensParameterName(): string
    {
        return 'max_completion_tokens';
    }
}
