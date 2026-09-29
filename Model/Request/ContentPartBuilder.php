<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Request;

class ContentPartBuilder
{
    protected const string PDF_MIME_TYPE = 'application/pdf';

    public function __construct(
        protected \MageSuite\AiCore\Model\Data\ContentPartFactory $contentPartFactory
    ) {
    }

    public function buildText(string $text): \MageSuite\AiCore\Model\Data\ContentPart
    {
        return $this->contentPartFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\ContentPart::TYPE => \MageSuite\AiCore\Model\Data\ContentPart::TYPE_TEXT,
            \MageSuite\AiCore\Model\Data\ContentPart::TEXT => $text,
        ]]);
    }

    public function buildImage(string $mimeType, string $base64Data): \MageSuite\AiCore\Model\Data\ContentPart
    {
        return $this->contentPartFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\ContentPart::TYPE => \MageSuite\AiCore\Model\Data\ContentPart::TYPE_IMAGE,
            \MageSuite\AiCore\Model\Data\ContentPart::MIME_TYPE => $mimeType,
            \MageSuite\AiCore\Model\Data\ContentPart::BASE64_DATA => $base64Data,
        ]]);
    }

    public function buildPdf(string $base64Data): \MageSuite\AiCore\Model\Data\ContentPart
    {
        return $this->contentPartFactory->create(['data' => [
            \MageSuite\AiCore\Model\Data\ContentPart::TYPE => \MageSuite\AiCore\Model\Data\ContentPart::TYPE_PDF,
            \MageSuite\AiCore\Model\Data\ContentPart::MIME_TYPE => self::PDF_MIME_TYPE,
            \MageSuite\AiCore\Model\Data\ContentPart::BASE64_DATA => $base64Data,
        ]]);
    }
}
