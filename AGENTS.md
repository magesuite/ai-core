# MageSuite_AiCore

## Overview

- Module: `MageSuite_AiCore`
- Namespace: `MageSuite\AiCore`
- Package: `creativestyle/magesuite-ai-core`
- GitLab repo: `magesuite/ai-core`
- Project: reusable MageSuite module (MGS-5798)
- Depends on:
  - `Magento_Config`, `Magento_Store`: provider configuration, `Encrypted` backend for API keys
- Admin config: MageSuite tab, section `ai_core`, group `providers` (default scope only; split into `etc/adminhtml/system/providers/*.xml`)
- ACL: `MageSuite_AiCore::config`
- Config reader: `Helper/Configuration/Providers/{Anthropic,OpenAi,OpenRouter,Local}.php`
- Used by: `magesuite-ai-bundle-generator`, `magesuite-content-constructor-ai`, `magesuite-review`, `magesuite-smart-cart`

## Summary

Shared AI layer for MageSuite modules: one admin place for the API keys, endpoints and default models of Anthropic, OpenRouter, OpenAI and a self-hosted Ollama-compatible server, plus provider-neutral text clients and image generators. Calling modules pick a provider code and send a `RequestInterface` (system prompt, text/image/PDF parts, optional strict JSON schema, model override, max tokens, timeout, debug logger) or an `ImageRequest` (prompt, size, model, quality, reference images). It handles payload mapping per provider, refusal/truncation flags, error-to-`LocalizedException` mapping and redacted debug logging. It has no frontend, cron, DB tables or entry points of its own.

## Features

### 1. Text clients (MGS-5798)

- Entry: `Model/Client/ClientPool.php::getClient($code)`; pool in `etc/di.xml`: `anthropic` → `Model/Client/Anthropic.php`, `openrouter` / `openai` → `AbstractChatCompletions` subclasses, `local` → `Model/Client/Ollama.php`; provider codes in `Model/Config/Source/Provider.php` (use it as the calling module's provider select)
- Config: `ai_core/providers/<code>/api_key` (encrypted, marked sensitive in `TypePool`), `.../model`; defaults `claude-sonnet-5`, `anthropic/claude-sonnet-5`, `gpt-5-mini`; local: `endpoint` `http://ollama:11434`, `model` `qwen2.5vl`, `num_ctx` `8192`, `keep_alive` `30m`
- Logic:
  - empty request `MODEL` falls back to the provider's configured model
  - `OUTPUT_SCHEMA`: OpenAI/OpenRouter `response_format` json_schema with `strict: true` (OpenRouter adds `provider.require_parameters`), Anthropic `output_config.format`, Ollama `format`; `JSON_MODE` only affects Ollama
  - PDF parts only for Anthropic (`canProcessPdf()`); the others throw before sending
  - Anthropic options: `OPTION_EFFORT`, `OPTION_ADAPTIVE_THINKING`, `OPTION_REFUSAL_FALLBACK` (beta header + `fallbacks`); Ollama: `OPTION_NUM_CTX` overrides the config value
- Gotchas:
  - schemas must require all properties and set `additionalProperties: false`, or strict mode rejects them
  - OpenAI uses `max_completion_tokens`, the others `max_tokens`; Ollama sends `num_predict` only when max tokens > 0
  - Ollama never reports a refusal; the `HttpRequest` provider code is `ollama`, the pool key is `local`
  - api keys are read at store scope with no store ID, but the fields are default-scope only

### 2. Image generators (MGS-5798)

- Entry: `Model/Image/ImageGeneratorPool.php::getGenerator($code)`; `openai`, `openrouter`, `local` (no Anthropic)
- Logic:
  - the image model has no default; an empty `ImageRequest::MODEL` throws before any request
  - OpenAI: `/v1/images/generations`, or multipart `/v1/images/edits` with `image[]` files when reference images are given (`Model/Client/MultipartBodyBuilder.php`)
  - OpenRouter: `/api/v1/images` with the size reduced to an `aspect_ratio` (GCD) and reference images as `input_references` data URIs
  - Ollama: `<endpoint>/v1/images/generations`, rejects reference images; always returns the decoded binary of `data[0].b64_json`
- Gotchas:
  - check `canUseReferenceImages()` before passing `REFERENCE_IMAGES`; non-image content parts in that list are silently dropped

### 3. HTTP transport and debug logging (AI-5)

- Entry: `Model/Client/HttpTransport.php` (`post`, `postMultipart`), `Model/Client/PayloadRedactor.php`
- Logic:
  - non-200, unreadable JSON or an `error` key → `LocalizedException` with the provider's message; transport failures are logged to the system logger and rethrown with a generic message
  - request and response go to the caller's `DEBUG_LOGGER` only; base64 (`images`, `data`, `b64_json`, data URIs) is omitted and strings are cut at 20 000 chars
- Gotchas:
  - JSON goes through `Model/Client/Serializer/Json.php`, an empty subclass of Magento's JSON serializer injected only here, so project preferences on `Magento\Framework\Serialize\Serializer\Json` cannot change the payload (AI-5); do not replace it with `SerializerInterface`
  - only `CURLOPT_TIMEOUT` is set, from the request's `TIMEOUT`; a caller that omits it sends `0`, i.e. no timeout, and there is no connect timeout

## Known inaccuracies

- `README.md` starts with a placeholder Confluence URL (`.../wiki/spaces/MGSDEV/pages/`) without a page ID
- `README.md` names "Smart Cart and Content Constructor AI" as users; Bundle Generator and Review also use the module

## Tests

- `Test/Integration/Model/Client/`: Anthropic, chat-completions (OpenAI/OpenRouter) and Ollama payloads, refusal/truncation flags, PDF rejection, missing key, HTTP errors, debug-log redaction, timeout; `Test/Integration/Model/Image/GeneratorsTest.php`: payloads, reference images, missing model/image. Curl is mocked, no real provider calls
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-ai-core/Test/` (run as in `mgs-cli`)
- Not covered: `MultipartBodyBuilder` byte layout against the real OpenAI API
