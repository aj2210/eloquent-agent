<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tools;

use AnujJain\EloquentAgent\Contracts\Tool;
use AnujJain\EloquentAgent\Exceptions\ToolException;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Support\QueryCompiler;
use AnujJain\EloquentAgent\Tools\Concerns\HasFilterSchema;
use Illuminate\Database\Eloquent\Model;

class AggregateTool implements Tool
{
    use HasFilterSchema;

    private const FUNCTIONS = ['count', 'sum', 'avg', 'min', 'max'];

    /**
     * Alias for the computed column. Deliberately unlikely to collide with a
     * real column being grouped on.
     */
    private const RESULT_ALIAS = 'agg_value';

    public function __construct(private readonly ModelRegistry $registry)
    {
    }

    public function name(): string
    {
        return 'aggregate_records';
    }

    public function description(): string
    {
        return 'Compute a count, sum, average, minimum or maximum over one model, optionally filtered '
            .'and optionally broken down by a column. Prefer this over reading rows whenever the '
            .'question asks "how many", "how much", "what is the average" or "per <something>".';
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'model' => $this->modelSchema(),
                'function' => [
                    'type' => 'string',
                    'enum' => self::FUNCTIONS,
                ],
                'column' => [
                    'type' => 'string',
                    'description' => 'The column to aggregate. Not needed for "count".',
                ],
                'filters' => $this->filterSchema(),
                'group_by' => [
                    'type' => 'string',
                    'description' => 'Optional. Returns one result per distinct value of this column.',
                ],
            ],
            'required' => ['model', 'function'],
        ];
    }

    public function handle(array $input): array
    {
        $model = $this->registry->get((string) ($input['model'] ?? ''));
        $function = strtolower((string) ($input['function'] ?? ''));

        if (! in_array($function, self::FUNCTIONS, true)) {
            throw ToolException::aggregateNotAllowed($function, self::FUNCTIONS);
        }

        $column = null;

        if ($function !== 'count') {
            $column = $model->assertColumn(
                (string) ($input['column'] ?? throw ToolException::missingArgument('column'))
            );
        }

        $groupBy = isset($input['group_by']) && $input['group_by'] !== ''
            ? $model->assertColumn((string) $input['group_by'])
            : null;

        $query = $model->newQuery();
        QueryCompiler::applyFilters($query, $model, (array) ($input['filters'] ?? []));

        $result = [
            'model' => $model->alias,
            'function' => $function,
            'column' => $column,
        ];

        if ($groupBy === null) {
            $result['value'] = $this->scalar($query, $function, $column);

            return $result;
        }

        // Identifiers here are already constrained: $function comes from a
        // fixed list and $column has passed the registry allowlist. Wrapping
        // through the grammar keeps quoting correct across drivers.
        $grammar = $query->getQuery()->getGrammar();

        $expression = $function === 'count'
            ? 'count(*)'
            : sprintf('%s(%s)', $function, $grammar->wrap($column));

        $rows = $query->select([$groupBy])
            ->selectRaw($expression.' as '.$grammar->wrap(self::RESULT_ALIAS))
            ->groupBy($groupBy)
            ->get();

        $result['group_by'] = $groupBy;
        $result['groups'] = $rows->map(fn (Model $row): array => [
            'group' => $row->getAttribute($groupBy),
            'value' => $row->getAttribute(self::RESULT_ALIAS),
        ])->values()->all();

        return $result;
    }

    private function scalar(mixed $query, string $function, ?string $column): mixed
    {
        return match ($function) {
            'count' => $query->count(),
            'sum' => $query->sum($column),
            'avg' => $query->avg($column),
            'min' => $query->min($column),
            'max' => $query->max($column),
        };
    }
}
