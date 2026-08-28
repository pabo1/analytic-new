<?php

namespace App\Services\Nlq;

use RuntimeException;

class NlqTranslationException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self(
            'NLQ-провайдер не настроен или не хватает креда: проверьте NLQ_DRIVER в .env '.
            '(gemini | grok | claude) и соответствующий API-ключ (GEMINI_API_KEY / XAI_API_KEY / '.
            'ANTHROPIC_API_KEY). По умолчанию — бесплатный Google Gemini (см. config/nlq.php).'
        );
    }

    public static function providerError(string $message): self
    {
        return new self("Не удалось разобрать вопрос: {$message}");
    }

    public static function noToolCall(): self
    {
        return new self('Модель не вернула структурированный план запроса (ответила текстом вместо tool-вызова). Переформулируйте вопрос.');
    }
}
