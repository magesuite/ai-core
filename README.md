https://creativestyle.atlassian.net/wiki/spaces/MGSDEV/pages/

# MageSuite AI Core

Shared AI provider configuration (Stores → Configuration → MageSuite → AI Core), text clients and image generators
for MageSuite modules such as Smart Cart and Content Constructor AI.

## Providers

| Code (`Model\Config\Source\Provider`) | Text client | Image generator | Reads PDF documents |
|---|---|---|---|
| `anthropic` | `Model\Client\Anthropic` | – | yes |
| `openai` | `Model\Client\OpenAi` | `Model\Image\OpenAi` | no, send page images |
| `openrouter` | `Model\Client\OpenRouter` | `Model\Image\OpenRouter` | no, send page images |
| `local` | `Model\Client\Ollama` | `Model\Image\Ollama` | no, send page images |

API keys, endpoints and default models come from AI Core. The calling module chooses the provider and passes
everything feature-specific (prompt, model override, max tokens, timeout, debug logger) in the request.

## Text request

```php
$client = $this->clientPool->getClient($this->configuration->getProvider());

$response = $client->send($this->requestFactory->create(['data' => [
    \MageSuite\AiCore\Api\Data\RequestInterface::SYSTEM_PROMPT => 'You are ...',
    \MageSuite\AiCore\Api\Data\RequestInterface::CONTENT_PARTS => [
        $this->contentPartBuilder->buildPdf(base64_encode($pdf)),
        $this->contentPartBuilder->buildText('Extract every product line.'),
    ],
    \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA => $jsonSchema,
    \MageSuite\AiCore\Api\Data\RequestInterface::OUTPUT_SCHEMA_NAME => 'order_items',
    \MageSuite\AiCore\Api\Data\RequestInterface::MODEL => '',
    \MageSuite\AiCore\Api\Data\RequestInterface::MAX_TOKENS => 4096,
    \MageSuite\AiCore\Api\Data\RequestInterface::TIMEOUT => 90,
    \MageSuite\AiCore\Api\Data\RequestInterface::DEBUG_LOGGER => $isDebugEnabled ? $this->debugLogger : null,
]]));

$response->getText();
$response->isRefused();
$response->isTruncated();
```

- An empty `MODEL` uses the provider's model configured in AI Core.
- `OUTPUT_SCHEMA` enables structured outputs (every object must require all properties and forbid additional ones).
  Without a schema, `JSON_MODE => true` asks providers that support a generic JSON mode (Ollama) for JSON.
- Only send `buildPdf()` parts when `$client->canProcessPdf()` is true; otherwise send each page as `buildImage()`.
- Provider-specific options go in `OPTIONS`: `Anthropic::OPTION_EFFORT`, `OPTION_ADAPTIVE_THINKING`,
  `OPTION_REFUSAL_FALLBACK` and `Ollama::OPTION_NUM_CTX` (overrides the AI Core context window).
- `DEBUG_LOGGER` is the calling module's own logger. When set, request and response are logged with base64 data
  omitted and long values truncated.
- Connection failures, HTTP errors, provider errors and unreadable responses are thrown as `LocalizedException`.

## Image request

```php
$image = $this->imageGeneratorPool->getGenerator('openai')->generate(
    $this->imageRequestFactory->create(['data' => [
        \MageSuite\AiCore\Model\Data\ImageRequest::PROMPT => 'A sunny beach, no text',
        \MageSuite\AiCore\Model\Data\ImageRequest::WIDTH => 1536,
        \MageSuite\AiCore\Model\Data\ImageRequest::HEIGHT => 1024,
        \MageSuite\AiCore\Model\Data\ImageRequest::MODEL => 'gpt-image-1',
        \MageSuite\AiCore\Model\Data\ImageRequest::QUALITY => 'medium',
        \MageSuite\AiCore\Model\Data\ImageRequest::TIMEOUT => 300,
    ]])
);
```

The image model is required: AI Core has no default image model, so the calling module configures it.

To build the image from existing photos (e.g. a product placed in a new scene), pass them as reference images and check
`canUseReferenceImages()` first:

```php
\MageSuite\AiCore\Model\Data\ImageRequest::REFERENCE_IMAGES => [
    $this->contentPartBuilder->buildImage('image/jpeg', base64_encode($productPhoto)),
],
```

| Generator | Reference images |
|---|---|
| `openai` | yes - sent as multipart `image[]` files to `/v1/images/edits` |
| `openrouter` | yes - sent as `input_references` data URLs to `/api/v1/images`; the model must support them |
| `local` | no - throws `LocalizedException` |
