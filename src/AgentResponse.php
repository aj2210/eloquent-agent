<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent;

class AgentResponse
{
    /**
     * @param  list<AgentStep>  $steps
     */
    public function __construct(
        public readonly string $answer,
        public readonly array $steps,
        public readonly string $model,
        public readonly string $stopReason,
        public readonly bool $budgetExhausted = false,
    ) {
    }

    public function __toString(): string
    {
        return $this->answer;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'answer' => $this->answer,
            'model' => $this->model,
            'stop_reason' => $this->stopReason,
            'budget_exhausted' => $this->budgetExhausted,
            'steps' => array_map(fn (AgentStep $step): array => $step->toArray(), $this->steps),
        ];
    }
}
