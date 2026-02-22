<?php

declare(strict_types=1);

namespace Dickless;

use Dickless\Models\ChatRequest;
use Dickless\Models\ChatResponse;
use Dickless\Models\CreditBalance;
use Dickless\Models\CreditTransaction;
use Dickless\Models\ModerateResponse;
use Dickless\Models\RedactResponse;
use Dickless\Models\RoastResponse;
use Dickless\Models\SanitizeResponse;
use Dickless\Models\OcrResponse;
use Dickless\Models\ScreenshotResponse;
use Dickless\Models\SentimentResponse;
use Dickless\Models\ShortenResponse;
use Dickless\Models\ShortUrlStats;
use Dickless\Models\SummarizeResponse;
use Dickless\Models\TranslateResponse;
use Dickless\Models\ValidateResponse;

/**
 * Official PHP client for the dickless.io API platform.
 *
 * Usage:
 *
 *   $client = new DicklessClient('dk_live_...');
 *   $result = $client->moderateText('hello world');
 */
class DicklessClient
{
    private string $apiKey;
    private string $baseUrl;
    private ?string $defaultGatewayMode;

    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://dickless.io',
        ?string $defaultGatewayMode = null,
    ) {
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->defaultGatewayMode = $defaultGatewayMode;
    }

    // ---- Internal ----------------------------------------------------------

    /**
     * Send an HTTP request and return the parsed `data` field from the response.
     *
     * @param array<string, mixed>|null $body
     * @return mixed
     * @throws DicklessException
     */
    private function request(string $method, string $path, ?array $body = null): mixed
    {
        $url = $this->baseUrl . $path;

        $ch = curl_init();

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            }
        } elseif (strtoupper($method) === 'GET') {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        }

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new DicklessException("Network error: {$error}", 'NETWORK_ERROR');
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode((string) $response, true);

        if (!is_array($payload)) {
            throw new DicklessException(
                "Failed to parse API response (HTTP {$statusCode})",
                'PARSE_ERROR',
            );
        }

        if (empty($payload['success']) || !array_key_exists('data', $payload)) {
            $error = $payload['error'] ?? [];
            throw new DicklessException(
                $error['message'] ?? "API error (HTTP {$statusCode})",
                $error['code'] ?? 'UNKNOWN',
            );
        }

        return $payload['data'];
    }

    // ---- Content Moderation ------------------------------------------------

    /**
     * Analyze text for toxicity, hate speech, violence, and other harmful content.
     */
    public function moderateText(string $text): ModerateResponse
    {
        $data = $this->request('POST', '/api/v1/moderate/text', ['text' => $text]);
        return ModerateResponse::fromArray($data);
    }

    /**
     * Analyze an image for NSFW content.
     *
     * @param string $image Base64-encoded image data or a public URL.
     * @param string|null $format Optional image format hint ("png", "jpeg", "webp").
     */
    public function moderateImage(string $image, ?string $format = null): ModerateResponse
    {
        $body = ['image' => $image];
        if ($format !== null) {
            $body['format'] = $format;
        }
        $data = $this->request('POST', '/api/v1/moderate/image', $body);
        return ModerateResponse::fromArray($data);
    }

    // ---- PII Redaction -----------------------------------------------------

    /**
     * Strip personally identifiable information from text.
     *
     * @param string[] | null $entities Optional list of entity types to target.
     */
    public function redact(string $text, ?array $entities = null): RedactResponse
    {
        $body = ['text' => $text];
        if ($entities !== null) {
            $body['entities'] = $entities;
        }
        $data = $this->request('POST', '/api/v1/redact', $body);
        return RedactResponse::fromArray($data);
    }

    // ---- AI Gateway --------------------------------------------------------

    /**
     * Send a chat completion request through the unified AI gateway.
     *
     * @param ChatRequest|array<string, mixed> $request
     */
    public function chat(ChatRequest|array $request): ChatResponse
    {
        if ($request instanceof ChatRequest) {
            $body = $request->toArray();
        } else {
            $body = $request;
        }

        if (empty($body['gateway_mode']) && $this->defaultGatewayMode !== null) {
            $body['gateway_mode'] = $this->defaultGatewayMode;
        }

        $data = $this->request('POST', '/api/v1/ai/chat', $body);
        return ChatResponse::fromArray($data);
    }

    /**
     * Get current credit balance for dedicated mode.
     */
    public function getCreditBalance(): CreditBalance
    {
        $data = $this->request('GET', '/api/v1/ai/manage/credits/balance');
        return CreditBalance::fromArray($data);
    }

    /**
     * Get credit transaction history.
     *
     * @return CreditTransaction[]
     */
    public function getCreditTransactions(): array
    {
        $data = $this->request('GET', '/api/v1/ai/manage/credits/transactions');
        return array_map(
            fn(array $t) => CreditTransaction::fromArray($t),
            $data,
        );
    }

    // ---- Prompt Sanitizer --------------------------------------------------

    /**
     * Detect and neutralize prompt injection attacks.
     */
    public function sanitize(string $prompt, bool $strict = false): SanitizeResponse
    {
        $body = ['prompt' => $prompt, 'strict' => $strict];
        $data = $this->request('POST', '/api/v1/sanitize', $body);
        return SanitizeResponse::fromArray($data);
    }

    // ---- URL Shortener -----------------------------------------------------

    /**
     * Create a short URL with optional custom code and QR code generation.
     */
    public function shorten(string $url, ?string $customCode = null): ShortenResponse
    {
        $body = ['url' => $url];
        if ($customCode !== null) {
            $body['customCode'] = $customCode;
        }
        $data = $this->request('POST', '/api/v1/shorten', $body);
        return ShortenResponse::fromArray($data);
    }

    /**
     * Get click analytics for a short URL.
     */
    public function getShortUrlStats(string $code): ShortUrlStats
    {
        $data = $this->request('GET', "/api/v1/shorten/{$code}/stats");
        return ShortUrlStats::fromArray($data);
    }

    // ---- Validation --------------------------------------------------------

    /**
     * Validate a value against a given type.
     *
     * @param string $type  Validation type (e.g. "email", "url", "phone").
     * @param string $value The value to validate.
     * @param bool|null $deep Optional deep validation flag.
     */
    public function validate(string $type, string $value, ?bool $deep = null): ValidateResponse
    {
        $body = ['type' => $type, 'value' => $value];
        if ($deep !== null) {
            $body['deep'] = $deep;
        }
        $data = $this->request('POST', '/api/v1/validate', $body);
        return ValidateResponse::fromArray($data);
    }

    // ---- OCR ---------------------------------------------------------------

    /**
     * Extract text from an image using OCR.
     *
     * @param string $image Base64-encoded image data or a public URL.
     * @param string|null $format Optional image format hint.
     * @param string|null $language Optional language hint.
     */
    public function ocr(string $image, ?string $format = null, ?string $language = null): OcrResponse
    {
        $body = ['image' => $image];
        if ($format !== null) {
            $body['format'] = $format;
        }
        if ($language !== null) {
            $body['language'] = $language;
        }
        $data = $this->request('POST', '/api/v1/ocr', $body);
        return OcrResponse::fromArray($data);
    }

    // ---- Translation -------------------------------------------------------

    /**
     * Translate text to a target language.
     *
     * @param string $text The text to translate.
     * @param string $to Target language code (e.g. "es", "fr").
     * @param string|null $from Optional source language code (null for auto-detection).
     * @param string|null $model Optional translation model.
     */
    public function translate(string $text, string $to, ?string $from = null, ?string $model = null): TranslateResponse
    {
        $body = ['text' => $text, 'to' => $to];
        if ($from !== null) {
            $body['from'] = $from;
        }
        if ($model !== null) {
            $body['model'] = $model;
        }
        $data = $this->request('POST', '/api/v1/translate', $body);
        return TranslateResponse::fromArray($data);
    }

    // ---- Screenshot --------------------------------------------------------

    /**
     * Capture a screenshot of a web page.
     *
     * @param string $url The URL to capture.
     * @param string|null $format Optional image format (e.g. "png", "jpeg").
     * @param int|null $width Optional viewport width.
     * @param int|null $height Optional viewport height.
     * @param bool|null $fullPage Optional full-page capture flag.
     * @param int|null $waitFor Optional wait time in milliseconds.
     */
    public function screenshot(
        string $url,
        ?string $format = null,
        ?int $width = null,
        ?int $height = null,
        ?bool $fullPage = null,
        ?int $waitFor = null,
    ): ScreenshotResponse {
        $body = ['url' => $url];
        if ($format !== null) {
            $body['format'] = $format;
        }
        if ($width !== null) {
            $body['width'] = $width;
        }
        if ($height !== null) {
            $body['height'] = $height;
        }
        if ($fullPage !== null) {
            $body['fullPage'] = $fullPage;
        }
        if ($waitFor !== null) {
            $body['waitFor'] = $waitFor;
        }
        $data = $this->request('POST', '/api/v1/screenshot', $body);
        return ScreenshotResponse::fromArray($data);
    }

    // ---- Sentiment Analysis ------------------------------------------------

    /**
     * Analyse text for sentiment.
     *
     * @param string $text The text to analyse.
     * @param string|null $granularity Optional granularity (e.g. "sentence", "paragraph").
     */
    public function sentiment(string $text, ?string $granularity = null): SentimentResponse
    {
        $body = ['text' => $text];
        if ($granularity !== null) {
            $body['granularity'] = $granularity;
        }
        $data = $this->request('POST', '/api/v1/sentiment', $body);
        return SentimentResponse::fromArray($data);
    }

    // ---- Summarization -----------------------------------------------------

    /**
     * Summarize text or a web page.
     *
     * @param string|null $text Optional text to summarize.
     * @param string|null $url Optional URL to summarize.
     * @param int|null $maxLength Optional maximum summary length.
     * @param string|null $format Optional output format.
     */
    public function summarize(
        ?string $text = null,
        ?string $url = null,
        ?int $maxLength = null,
        ?string $format = null,
    ): SummarizeResponse {
        $body = [];
        if ($text !== null) {
            $body['text'] = $text;
        }
        if ($url !== null) {
            $body['url'] = $url;
        }
        if ($maxLength !== null) {
            $body['maxLength'] = $maxLength;
        }
        if ($format !== null) {
            $body['format'] = $format;
        }
        $data = $this->request('POST', '/api/v1/summarize', $body);
        return SummarizeResponse::fromArray($data);
    }

    // ---- Roast -------------------------------------------------------------

    /**
     * Generate an AI-powered roast for text content.
     *
     * @param string $type Roast type: "resume", "landing_page", "code", "linkedin", or "general".
     * @param string $severity Roast severity: "mild", "medium", or "brutal".
     */
    public function roast(string $text, string $type = 'general', string $severity = 'brutal'): RoastResponse
    {
        $data = $this->request('POST', '/api/v1/roast', [
            'text' => $text,
            'type' => $type,
            'severity' => $severity,
        ]);
        return RoastResponse::fromArray($data);
    }
}
