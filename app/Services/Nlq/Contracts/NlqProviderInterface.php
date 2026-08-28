<?php

namespace App\Services\Nlq\Contracts;

use App\Services\Nlq\Data\NlqQueryPlan;

/**
 * Переводчик "вопрос сотрудника на естественном языке" -> NlqQueryPlan.
 *
 * Провайдер обязан отвечать ТОЛЬКО через строго типизированный tool-schema
 * (см. GrokNlqProvider::TOOL_SCHEMA) — никогда сырым SQL и никогда произвольным
 * текстом, исполняемым как запрос. Реализация подключается через NLQ_DRIVER и
 * биндинг в AppServiceProvider, так что смена провайдера (например, Grok на
 * Claude или Gemini, когда выделят бюджет) не требует правок ни в
 * NlqQueryExecutor, ни в Livewire-компоненте.
 */
interface NlqProviderInterface
{
    public function translate(string $question): NlqQueryPlan;
}
