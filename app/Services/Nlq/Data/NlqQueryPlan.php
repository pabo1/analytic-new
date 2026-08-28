<?php

namespace App\Services\Nlq\Data;

/**
 * Структурированный, провалидированный план запроса, извлечённый LLM из вопроса
 * сотрудника на естественном языке. НЕ содержит SQL — только перечисляемые
 * фильтры/группировку, которые NlqQueryExecutor превращает в безопасный
 * Eloquent-запрос по готовым таблицам витрины.
 */
final readonly class NlqQueryPlan
{
    public function __construct(
        public ?string $status = null,
        public ?string $abcGroup = null,
        public ?string $logistician = null,
        public ?string $groupBy = null,
        public string $chartType = 'table',
        public string $summary = '',
    ) {}
}
