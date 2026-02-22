<?php

declare(strict_types=1);

namespace Dickless\Models;

// ---------------------------------------------------------------------------
// Content Moderation
// ---------------------------------------------------------------------------

class ModerationCategory
{
    public function __construct(
        public readonly string $label,
        public readonly float $confidence,
        public readonly bool $flagged,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            label: $data['label'],
            confidence: (float) $data['confidence'],
            flagged: (bool) $data['flagged'],
        );
    }
}

class ModerateResponse
{
    /**
     * @param ModerationCategory[] $categories
     */
    public function __construct(
        public readonly bool $safe,
        public readonly array $categories,
        public readonly float $overallScore,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            safe: (bool) $data['safe'],
            categories: array_map(
                fn(array $c) => ModerationCategory::fromArray($c),
                $data['categories'] ?? [],
            ),
            overallScore: (float) $data['overallScore'],
        );
    }
}

// ---------------------------------------------------------------------------
// PII Redaction
// ---------------------------------------------------------------------------

class RedactedEntity
{
    public function __construct(
        public readonly string $type,
        public readonly string $original,
        public readonly int $start,
        public readonly int $end,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: $data['type'],
            original: $data['original'],
            start: (int) $data['start'],
            end: (int) $data['end'],
        );
    }
}

class RedactResponse
{
    /**
     * @param RedactedEntity[] $entities
     */
    public function __construct(
        public readonly string $redacted,
        public readonly array $entities,
        public readonly int $entityCount,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            redacted: $data['redacted'],
            entities: array_map(
                fn(array $e) => RedactedEntity::fromArray($e),
                $data['entities'] ?? [],
            ),
            entityCount: (int) $data['entityCount'],
        );
    }
}

// ---------------------------------------------------------------------------
// AI Gateway
// ---------------------------------------------------------------------------

class ChatMessage
{
    public function __construct(
        public readonly string $role,
        public readonly string $content,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            role: $data['role'],
            content: $data['content'],
        );
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return ['role' => $this->role, 'content' => $this->content];
    }
}

class ChatChoice
{
    public function __construct(
        public readonly ChatMessage $message,
        public readonly ?string $finishReason,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            message: ChatMessage::fromArray($data['message']),
            finishReason: $data['finish_reason'] ?? null,
        );
    }
}

class ChatUsage
{
    public function __construct(
        public readonly int $promptTokens,
        public readonly int $completionTokens,
        public readonly int $totalTokens,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            promptTokens: (int) $data['prompt_tokens'],
            completionTokens: (int) $data['completion_tokens'],
            totalTokens: (int) $data['total_tokens'],
        );
    }
}

class ChatResponse
{
    /**
     * @param ChatChoice[] $choices
     */
    public function __construct(
        public readonly string $id,
        public readonly string $model,
        public readonly string $provider,
        public readonly array $choices,
        public readonly ChatUsage $usage,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            model: $data['model'],
            provider: $data['provider'],
            choices: array_map(
                fn(array $c) => ChatChoice::fromArray($c),
                $data['choices'] ?? [],
            ),
            usage: ChatUsage::fromArray($data['usage']),
        );
    }
}

class ChatRequest
{
    /**
     * @param ChatMessage[] $messages
     */
    public function __construct(
        public readonly string $model,
        public readonly array $messages,
        public readonly ?string $provider = null,
        public readonly ?float $temperature = null,
        public readonly ?int $maxTokens = null,
        public readonly bool $stream = false,
        public readonly ?string $gatewayMode = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $body = [
            'model' => $this->model,
            'messages' => array_map(
                fn(ChatMessage $m) => $m->toArray(),
                $this->messages,
            ),
        ];

        if ($this->provider !== null) {
            $body['provider'] = $this->provider;
        }
        if ($this->temperature !== null) {
            $body['temperature'] = $this->temperature;
        }
        if ($this->maxTokens !== null) {
            $body['max_tokens'] = $this->maxTokens;
        }
        if ($this->stream) {
            $body['stream'] = $this->stream;
        }
        if ($this->gatewayMode !== null) {
            $body['gateway_mode'] = $this->gatewayMode;
        }

        return $body;
    }
}

// ---------------------------------------------------------------------------
// Prompt Sanitizer
// ---------------------------------------------------------------------------

class ThreatSpan
{
    public function __construct(
        public readonly int $start,
        public readonly int $end,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            start: (int) $data['start'],
            end: (int) $data['end'],
        );
    }
}

class DetectedThreat
{
    public function __construct(
        public readonly string $type,
        public readonly string $pattern,
        public readonly float $confidence,
        public readonly ?ThreatSpan $span = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: $data['type'],
            pattern: $data['pattern'],
            confidence: (float) $data['confidence'],
            span: isset($data['span']) ? ThreatSpan::fromArray($data['span']) : null,
        );
    }
}

class SanitizeResponse
{
    /**
     * @param DetectedThreat[] $threats
     */
    public function __construct(
        public readonly bool $clean,
        public readonly string $sanitized,
        public readonly float $threatScore,
        public readonly array $threats,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            clean: (bool) $data['clean'],
            sanitized: $data['sanitized'],
            threatScore: (float) $data['threatScore'],
            threats: array_map(
                fn(array $t) => DetectedThreat::fromArray($t),
                $data['threats'] ?? [],
            ),
        );
    }
}

// ---------------------------------------------------------------------------
// URL Shortener
// ---------------------------------------------------------------------------

class ShortenResponse
{
    public function __construct(
        public readonly string $code,
        public readonly string $shortUrl,
        public readonly string $targetUrl,
        public readonly ?string $qrCode = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: $data['code'],
            shortUrl: $data['shortUrl'],
            targetUrl: $data['targetUrl'],
            qrCode: $data['qrCode'] ?? null,
        );
    }
}

class ShortUrlStats
{
    public function __construct(
        public readonly string $code,
        public readonly string $targetUrl,
        public readonly int $clicks,
        public readonly string $createdAt,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: $data['code'],
            targetUrl: $data['targetUrl'],
            clicks: (int) $data['clicks'],
            createdAt: $data['createdAt'],
        );
    }
}

// ---------------------------------------------------------------------------
// Roast
// ---------------------------------------------------------------------------

class RoastResponse
{
    public function __construct(
        public readonly string $roast,
        public readonly string $type,
        public readonly string $severity,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            roast: $data['roast'],
            type: $data['type'],
            severity: $data['severity'],
        );
    }
}

// ---------------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------------

class ValidateResponse
{
    /**
     * @param string[] $errors
     */
    public function __construct(
        public readonly bool $valid,
        public readonly string $type,
        public readonly string $value,
        public readonly array $errors,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            valid: (bool) $data['valid'],
            type: $data['type'],
            value: $data['value'],
            errors: $data['errors'] ?? [],
        );
    }
}

// ---------------------------------------------------------------------------
// OCR
// ---------------------------------------------------------------------------

class OcrResponse
{
    public function __construct(
        public readonly string $text,
        public readonly float $confidence,
        public readonly string $language,
        public readonly int $pageCount,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            text: $data['text'],
            confidence: (float) $data['confidence'],
            language: $data['language'],
            pageCount: (int) $data['pageCount'],
        );
    }
}

// ---------------------------------------------------------------------------
// Translation
// ---------------------------------------------------------------------------

class TranslateResponse
{
    public function __construct(
        public readonly string $translatedText,
        public readonly string $detectedLanguage,
        public readonly string $targetLanguage,
        public readonly string $model,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            translatedText: $data['translatedText'],
            detectedLanguage: $data['detectedLanguage'],
            targetLanguage: $data['targetLanguage'],
            model: $data['model'],
        );
    }
}

// ---------------------------------------------------------------------------
// Screenshot
// ---------------------------------------------------------------------------

class ScreenshotResponse
{
    public function __construct(
        public readonly string $image,
        public readonly string $format,
        public readonly int $width,
        public readonly int $height,
        public readonly string $url,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            image: $data['image'],
            format: $data['format'],
            width: (int) $data['width'],
            height: (int) $data['height'],
            url: $data['url'],
        );
    }
}

// ---------------------------------------------------------------------------
// Sentiment Analysis
// ---------------------------------------------------------------------------

class SentimentResponse
{
    public function __construct(
        public readonly string $sentiment,
        public readonly float $score,
        public readonly float $positive,
        public readonly float $negative,
        public readonly float $neutral,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sentiment: $data['sentiment'],
            score: (float) $data['score'],
            positive: (float) $data['positive'],
            negative: (float) $data['negative'],
            neutral: (float) $data['neutral'],
        );
    }
}

// ---------------------------------------------------------------------------
// Summarization
// ---------------------------------------------------------------------------

class SummarizeResponse
{
    public function __construct(
        public readonly string $summary,
        public readonly int $originalLength,
        public readonly int $summaryLength,
        public readonly string $format,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            summary: $data['summary'],
            originalLength: (int) $data['originalLength'],
            summaryLength: (int) $data['summaryLength'],
            format: $data['format'],
        );
    }
}

// ---------------------------------------------------------------------------
// Credits / Billing
// ---------------------------------------------------------------------------

class CreditBalance
{
    public function __construct(
        public readonly int $balanceCents,
        public readonly int $lifetimePurchasedCents,
        public readonly int $lifetimeUsedCents,
        public readonly ?string $lastToppedUp = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            balanceCents: (int) $data['balanceCents'],
            lifetimePurchasedCents: (int) $data['lifetimePurchasedCents'],
            lifetimeUsedCents: (int) $data['lifetimeUsedCents'],
            lastToppedUp: $data['lastToppedUp'] ?? null,
        );
    }
}

class CreditTransaction
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly int $amountCents,
        public readonly int $balanceAfterCents,
        public readonly string $description,
        public readonly ?string $aiProvider = null,
        public readonly ?string $model = null,
        public readonly ?int $tokensUsed = null,
        public readonly string $createdAt = '',
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            type: $data['type'],
            amountCents: (int) $data['amountCents'],
            balanceAfterCents: (int) $data['balanceAfterCents'],
            description: $data['description'],
            aiProvider: $data['aiProvider'] ?? null,
            model: $data['model'] ?? null,
            tokensUsed: isset($data['tokensUsed']) ? (int) $data['tokensUsed'] : null,
            createdAt: $data['createdAt'] ?? '',
        );
    }
}
