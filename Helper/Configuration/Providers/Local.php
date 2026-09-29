<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Helper\Configuration\Providers;

class Local
{
    protected const string XML_PATH_ENDPOINT = 'ai_core/providers/local/endpoint';
    protected const string XML_PATH_MODEL = 'ai_core/providers/local/model';
    protected const string XML_PATH_NUM_CTX = 'ai_core/providers/local/num_ctx';
    protected const string XML_PATH_KEEP_ALIVE = 'ai_core/providers/local/keep_alive';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
    }

    public function getEndpoint(?int $storeId = null): string
    {
        return rtrim(trim((string) $this->getValue(self::XML_PATH_ENDPOINT, $storeId)), '/');
    }

    public function getModel(?int $storeId = null): string
    {
        return trim((string) $this->getValue(self::XML_PATH_MODEL, $storeId));
    }

    public function getNumCtx(?int $storeId = null): int
    {
        return (int) $this->getValue(self::XML_PATH_NUM_CTX, $storeId);
    }

    public function getKeepAlive(?int $storeId = null): string
    {
        return trim((string) $this->getValue(self::XML_PATH_KEEP_ALIVE, $storeId));
    }

    protected function getValue(string $path, ?int $storeId): mixed
    {
        return $this->scopeConfig->getValue(
            $path,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
