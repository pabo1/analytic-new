<?php

namespace Tests\Support;

use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\Data\NlqQueryPlan;

/**
 * Тестовый двойник NLQ-провайдера — отдаёт заранее заданный план запроса.
 */
class FakeNlqProvider implements NlqProviderInterface
{
    public function __construct(private readonly NlqQueryPlan $plan) {}

    public function translate(string $question): NlqQueryPlan
    {
        return $this->plan;
    }
}
