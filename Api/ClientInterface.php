<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Api;

/**
 * @api
 */
interface ClientInterface
{
    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function send(\MageSuite\AiCore\Api\Data\RequestInterface $request): \MageSuite\AiCore\Model\Data\Response;

    public function canProcessPdf(): bool;
}
