<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class MultipartBodyBuilder
{
    protected const string LINE_BREAK = "\r\n";
    protected const string PART = '--%s' . self::LINE_BREAK . '%s' . self::LINE_BREAK;
    protected const string FIELD_PART = 'Content-Disposition: form-data; name="%s"' . self::LINE_BREAK . self::LINE_BREAK . '%s';
    protected const string FILE_PART = 'Content-Disposition: form-data; name="%s"; filename="%s"' . self::LINE_BREAK
        . 'Content-Type: %s' . self::LINE_BREAK . self::LINE_BREAK
        . '%s';
    protected const string CLOSING_DELIMITER = '--%s--' . self::LINE_BREAK;
    protected const string FILE_NAME = 'file-%d.%s';
    protected const string DEFAULT_EXTENSION = 'bin';
    protected const array EXTENSIONS_BY_MIME_TYPE = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        protected \Magento\Framework\Math\Random $random
    ) {
    }

    public function createBoundary(): string
    {
        return sprintf('----MageSuiteAiCore%s', $this->random->getRandomString(24));
    }

    public function build(\MageSuite\AiCore\Model\Data\HttpRequest $httpRequest, string $boundary): string
    {
        $parts = array_merge($this->buildFieldParts($httpRequest->getPayload()), $this->buildFileParts($httpRequest->getFileField(), $httpRequest->getFileParts()));
        $body = '';

        foreach ($parts as $part) {
            $body .= sprintf(self::PART, $boundary, $part);
        }

        return $body . sprintf(self::CLOSING_DELIMITER, $boundary);
    }

    protected function buildFieldParts(array $fields): array
    {
        $fieldParts = [];

        foreach ($fields as $name => $value) {
            $fieldParts[] = sprintf(self::FIELD_PART, $name, $value);
        }

        return $fieldParts;
    }

    protected function buildFileParts(string $fileField, array $fileParts): array
    {
        $builtFileParts = [];

        foreach (array_values($fileParts) as $index => $filePart) {
            $builtFileParts[] = $this->buildFilePart($filePart, $fileField, $index + 1);
        }

        return $builtFileParts;
    }

    protected function buildFilePart(\MageSuite\AiCore\Model\Data\ContentPart $filePart, string $fileField, int $number): string
    {
        $mimeType = $filePart->getMimeType();
        $fileName = sprintf(self::FILE_NAME, $number, self::EXTENSIONS_BY_MIME_TYPE[$mimeType] ?? self::DEFAULT_EXTENSION);

        return sprintf(self::FILE_PART, $fileField, $fileName, $mimeType, (string) base64_decode($filePart->getBase64Data(), true));
    }
}
