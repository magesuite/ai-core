<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class OpenRouter extends \MageSuite\AiCore\Model\Client\AbstractChatCompletions
{
    protected const string API_URL = 'https://openrouter.ai/api/v1/chat/completions';

    protected function getProviderCode(): string
    {
        return 'openrouter';
    }

    protected function getProviderName(): string
    {
        return 'OpenRouter';
    }

    protected function getApiUrl(): string
    {
        return self::API_URL;
    }

    protected function buildPayload(\MageSuite\AiCore\Api\Data\RequestInterface $request): array
    {
        $payload = parent::buildPayload($request);

        if ($request->hasOutputSchema()) {
            $payload['provider'] = ['require_parameters' => true];
        }

        return $payload;
    }
}
