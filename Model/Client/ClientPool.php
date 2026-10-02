<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class ClientPool
{
    /**
     * @param \MageSuite\AiCore\Api\ClientInterface[] $clients
     */
    public function __construct(
        protected array $clients = []
    ) {
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getClient(string $providerCode): \MageSuite\AiCore\Api\ClientInterface
    {
        $client = $this->clients[$providerCode] ?? null;

        if (!$client instanceof \MageSuite\AiCore\Api\ClientInterface) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The AI provider "%1" is not available.', $providerCode)
            );
        }

        return $client;
    }
}
