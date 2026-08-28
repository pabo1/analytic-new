<?php

namespace App\Services\Nlq;

use RuntimeException;

class NlqTranslationException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self(
            'NLQ-провайдер не настроен: задайте NLQ_DRIVER в .env (grok | claude | gemini) '.
            'и соответствующие креды. Пока используется временно Grok (см. config/nlq.php) — '.
            'при смене бюджета на Claude/Gemini подключите реализацию NlqProviderInterface веткой в AppServiceProvider.'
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
