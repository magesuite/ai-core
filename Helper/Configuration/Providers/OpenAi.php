<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Helper\Configuration\Providers;

class OpenAi extends \MageSuite\AiCore\Helper\Configuration\Providers\AbstractProvider
{
    protected const string XML_PATH_API_KEY = 'ai_core/providers/openai/api_key';
    protected const string XML_PATH_MODEL = 'ai_core/providers/openai/model';

    protected function getApiKeyPath(): string
    {
        return self::XML_PATH_API_KEY;
    }

    protected function getModelPath(): string
    {
        return self::XML_PATH_MODEL;
    }
}
