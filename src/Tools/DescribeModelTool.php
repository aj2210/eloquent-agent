<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tools;

use AnujJain\EloquentAgent\Contracts\Tool;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Tools\Concerns\HasFilterSchema;

class DescribeModelTool implements Tool
{
    use HasFilterSchema;

    public function __construct(private readonly ModelRegistry $registry)
    {
    }

    public function name(): string
    {
        return 'describe_model';
    }

    public function description(): string
    {
        return 'Show the readable columns of one model and their types. '
            .'Use this before querying when you need to know what a column is called or what type it holds.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'model' => $this->modelSchema(),
            ],
            'required' => ['model'],
        ];
    }

    public function handle(array $input): array
    {
        $model = $this->registry->get((string) ($input['model'] ?? ''));

        return [
            'model' => $model->alias,
            'description' => $model->description,
            'table' => $model->table(),
            'columns' => $model->columnTypes(),
            'max_rows_per_query' => $model->maxLimit,
        ];
    }
}
