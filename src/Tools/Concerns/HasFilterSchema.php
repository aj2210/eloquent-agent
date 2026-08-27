<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tools\Concerns;

use AnujJain\EloquentAgent\Support\QueryCompiler;

trait HasFilterSchema
{
    /**
     * The shared JSON Schema fragment for a list of filters. Kept in one
     * place so the operator list the model is shown can never drift from the
     * one QueryCompiler actually enforces.
     *
     * @return array<string, mixed>
     */
    protected function filterSchema(): array
    {
        return [
            'type' => 'array',
            'description' => 'Conditions combined with AND. Omit to match all rows.',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'column' => [
                        'type' => 'string',
                        'description' => 'Must be one of the readable columns for this model.',
                    ],
                    'operator' => [
                        'type' => 'string',
                        'enum' => QueryCompiler::OPERATORS,
                        'description' => '"like" matches anywhere in the value. "between" takes [low, high].',
                    ],
                    'value' => [
                        'description' => 'A single value, or a list for "in", "not_in" and "between". Omit for the null checks.',
                    ],
                ],
                'required' => ['column', 'operator'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function modelSchema(): array
    {
        return [
            'type' => 'string',
            'description' => 'The model name, exactly as returned by list_models.',
        ];
    }
}
