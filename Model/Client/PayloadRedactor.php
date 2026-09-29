<?php

declare(strict_types=1);

namespace MageSuite\AiCore\Model\Client;

class PayloadRedactor
{
    public const int MAX_VALUE_LENGTH = 20000;
    protected const array BINARY_KEYS = ['images', 'data', 'b64_json'];
    protected const string DATA_URI_PATTERN = '#^data:[^;,]+;base64,#';

    public function redact(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $payload[$key] = in_array($key, self::BINARY_KEYS, true) ? $this->omit($value) : $this->redactValue($value);
        }

        return $payload;
    }

    public function truncate(string $value): string
    {
        if (strlen($value) <= self::MAX_VALUE_LENGTH) {
            return $value;
        }

        return sprintf(
            '%s... [%d bytes truncated]',
            substr($value, 0, self::MAX_VALUE_LENGTH),
            strlen($value) - self::MAX_VALUE_LENGTH
        );
    }

    protected function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redact($value);
        }

        if (!is_string($value)) {
            return $value;
        }

        return preg_match(self::DATA_URI_PATTERN, $value) === 1 ? $this->omit($value) : $this->truncate($value);
    }

    protected function omit(mixed $value): mixed
    {
        if (!is_array($value)) {
            return is_string($value) ? sprintf('[omitted %d chars]', strlen($value)) : $value;
        }

        return array_map(
            fn (mixed $item): mixed => is_array($item) ? $this->redact($item) : $this->omit($item),
            $value
        );
    }
}
