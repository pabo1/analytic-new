<?php

namespace App\Services\Nlq;

use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\Data\NlqQueryPlan;

/**
 * Заглушка по умолчанию (NLQ_DRIVER=null): явно падает с понятной ошибкой,
 * а не молча возвращает пустой план.
 */
class NullNlqProvider implements NlqProviderInterface
{
    public function translate(string $question): NlqQueryPlan
    {
        throw NlqTranslationException::notConfigured();
    }
}
