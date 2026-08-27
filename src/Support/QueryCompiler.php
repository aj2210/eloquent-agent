<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Support;

use AnujJain\EloquentAgent\Exceptions\ToolException;
use AnujJain\EloquentAgent\Registry\RegisteredModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns the model's structured filter description into an Eloquent query.
 *
 * The agent never writes SQL. It describes what it wants as data, and this
 * compiler decides whether that description is permissible — every column is
 * checked against the registry, and every operator against a fixed list.
 * A filter the compiler does not recognise is rejected rather than ignored.
 */
class QueryCompiler
{
    public const OPERATORS = [
        '=', '!=', '<', '<=', '>', '>=',
        'like', 'in', 'not_in', 'between', 'is_null', 'is_not_null',
    ];

    private const SCALAR_OPERATORS = ['=', '!=', '<', '<=', '>', '>='];

    /**
     * @param  list<array<string, mixed>>  $filters
     *
     * @throws ToolException
     */
    public static function applyFilters(Builder $query, RegisteredModel $model, array $filters): Builder
    {
        foreach ($filters as $filter) {
            if (! is_array($filter)) {
                throw ToolException::invalidFilter('each filter must be an object.');
            }

            $column = $model->assertColumn((string) ($filter['column'] ?? throw ToolException::missingArgument('filters[].column')));
            $operator = strtolower((string) ($filter['operator'] ?? '='));
            $value = $filter['value'] ?? null;

            if (! in_array($operator, self::OPERATORS, true)) {
                throw ToolException::operatorNotAllowed($operator, self::OPERATORS);
            }

            if (in_array($operator, self::SCALAR_OPERATORS, true) && is_array($value)) {
                throw ToolException::invalidFilter(
                    sprintf('operator "%s" expects a single value, not a list.', $operator)
                );
            }

            match ($operator) {
                '=', '!=', '<', '<=', '>', '>=' => $query->where($column, $operator, $value),
                'like' => $query->where($column, 'like', '%'.$value.'%'),
                'in' => $query->whereIn($column, self::nonEmptyList($value, 'in')),
                'not_in' => $query->whereNotIn($column, self::nonEmptyList($value, 'not_in')),
                'between' => $query->whereBetween($column, self::pair($value)),
                'is_null' => $query->whereNull($column),
                'is_not_null' => $query->whereNotNull($column),
            };
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>|null  $sort
     *
     * @throws ToolException
     */
    public static function applySort(Builder $query, RegisteredModel $model, ?array $sort): Builder
    {
        if ($sort === null || $sort === []) {
            return $query;
        }

        $column = $model->assertColumn((string) ($sort['column'] ?? throw ToolException::missingArgument('sort.column')));
        $direction = strtolower((string) ($sort['direction'] ?? 'asc'));

        if (! in_array($direction, ['asc', 'desc'], true)) {
            throw ToolException::invalidFilter('sort.direction must be "asc" or "desc".');
        }

        return $query->orderBy($column, $direction);
    }

    /**
     * @return list<mixed>
     *
     * @throws ToolException
     */
    private static function nonEmptyList(mixed $value, string $operator): array
    {
        $list = is_array($value) ? array_values($value) : [$value];

        if ($list === []) {
            throw ToolException::invalidFilter(sprintf('operator "%s" needs at least one value.', $operator));
        }

        return $list;
    }

    /**
     * @return array{0: mixed, 1: mixed}
     *
     * @throws ToolException
     */
    private static function pair(mixed $value): array
    {
        $list = is_array($value) ? array_values($value) : [];

        if (count($list) !== 2) {
            throw ToolException::invalidFilter('operator "between" needs exactly two values: [low, high].');
        }

        return [$list[0], $list[1]];
    }
}
