<?php

namespace App\Services\AiAnalytics;

use RuntimeException;

class AiAgentException extends RuntimeException
{
    public static function unreachable(string $message): self
    {
        return new self("AI-агент (n8n) не ответил: {$message}");
    }

    /**
     * Обычно значит, что workflow в n8n упал до узла "Respond to Webhook" -
     * например, Gemini временно перегружен (n8n делает 3 ретрая с задержкой,
     * см. Call Gemini в ai-analytics-agent.json, но если не помогло) - и n8n
     * вернул свою собственную страницу ошибки вместо ответа агента.
     */
    public static function malformedResponse(): self
    {
        return new self('AI-агент временно недоступен (возможно, перегружена модель) - попробуйте задать вопрос ещё раз через минуту.');
    }
}
