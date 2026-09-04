<?php

namespace App\Services\AiAnalytics;

use RuntimeException;

class AiAgentException extends RuntimeException
{
    public static function unreachable(string $message): self
    {
        return new self("AI-агент (n8n) не ответил: {$message}");
    }

    public static function malformedResponse(): self
    {
        return new self('AI-агент вернул ответ неожиданной структуры.');
    }
}
