<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tools;

use AnujJain\EloquentAgent\Contracts\Tool;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Support\QueryCompiler;
use AnujJain\EloquentAgent\Tools\Concerns\HasFilterSchema;
use Illuminate\Database\Eloquent\Model;

class QueryTool implements Tool
{
    use HasFilterSchema;

    public function __construct(
        private readonly ModelRegistry $registry,
        private readonly int $defaultLimit,
    ) {
    }

    public function name(): string
    {
        return 'query_records';
    }

    public function description(): string
    {
        return 'Read rows from one model, optionally filtered and sorted. Returns the matching rows. '
            .'Use aggregate_records instead when you only need a total, an average or a breakdown — '
            .'it is far cheaper than reading rows and counting them yourself.';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'model' => $this->modelSchema(),
                'columns' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => 'Columns to return. Omit for every readable column. Ask for fewer when you can.',
                ],
                'filters' => $this->filterSchema(),
                'sort' => [
                    'type' => 'object',
                    'properties' => [
                        'column' => ['type' => 'string'],
                        'direction' => ['type' => 'string', 'enum' => ['asc', 'desc']],
                    ],
                    'required' => ['column'],
                ],
                'limit' => [
                    'type' => 'integer',
                    'description' => 'Maximum rows to return. Capped by the model\'s configured limit.',
                ],
            ],
            'required' => ['model'],
        ];
    }

    public function handle(array $input): array
    {
        $model = $this->registry->get((string) ($input['model'] ?? ''));

        $columns = isset($input['columns']) && is_array($input['columns']) && $input['columns'] !== []
            ? $model->assertColumns(array_map('strval', array_values($input['columns'])))
            : $model->allowedColumns();

        $limit = $model->clampLimit(
            isset($input['limit']) ? (int) $input['limit'] : null,
            $this->defaultLimit,
        );

        $query = $model->newQuery();

        QueryCompiler::applyFilters($query, $model, (array) ($input['filters'] ?? []));
        QueryCompiler::applySort($query, $model, isset($input['sort']) ? (array) $input['sort'] : null);

        // One row over the limit tells us whether more exist, without a
        // second COUNT query over the same filters.
        $rows = $query->limit($limit + 1)->get($columns);

        $truncated = $rows->count() > $limit;

        $payload = $rows->take($limit)
            ->map(fn (Model $row): array => $row->only($columns))
            ->values()
            ->all();

        return [
            'model' => $model->alias,
            'returned' => count($payload),
            'truncated' => $truncated,
            'rows' => $payload,
        ];
    }
}
