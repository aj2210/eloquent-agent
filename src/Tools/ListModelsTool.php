<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tools;

use AnujJain\EloquentAgent\Contracts\Tool;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Registry\RegisteredModel;

class ListModelsTool implements Tool
{
    public function __construct(private readonly ModelRegistry $registry)
    {
    }

    public function name(): string
    {
        return 'list_models';
    }

    public function description(): string
    {
        return 'List every data model you are allowed to read, with a short description of each. '
            .'Call this first when you are unsure which model holds the data the question is about.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => (object) [],
        ];
    }

    public function handle(array $input): array
    {
        return [
            'models' => array_values(array_map(
                fn (RegisteredModel $model): array => [
                    'name' => $model->alias,
                    'description' => $model->description,
                    'columns' => $model->allowedColumns(),
                ],
                $this->registry->all(),
            )),
        ];
    }
}
