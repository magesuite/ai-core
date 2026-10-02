<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Helper\Configuration\Providers;

abstract class AbstractProvider
{
    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        protected \Magento\Framework\Encryption\EncryptorInterface $encryptor
    ) {
    }

    abstract protected function getApiKeyPath(): string;

    abstract protected function getModelPath(): string;

    public function getApiKey(?int $storeId = null): string
    {
        $value = (string) $this->getValue($this->getApiKeyPath(), $storeId);

        if ($value === '') {
            return '';
        }

        return (string) $this->encryptor->decrypt($value);
    }

    public function getModel(?int $storeId = null): string
    {
        return trim((string) $this->getValue($this->getModelPath(), $storeId));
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
