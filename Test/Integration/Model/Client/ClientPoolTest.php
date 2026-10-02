<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Test\Integration\Model\Client;

class ClientPoolTest extends \PHPUnit\Framework\TestCase
{
    public function testUnknownProviderIsReported(): void
    {
        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->expectExceptionMessage('The AI provider "unknown" is not available.');

        \Magento\TestFramework\Helper\Bootstrap::getObjectManager()
            ->create(\MageSuite\AiCore\Model\Client\ClientPool::class)
            ->getClient('unknown');
    }
}
