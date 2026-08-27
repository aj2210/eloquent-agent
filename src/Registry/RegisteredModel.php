<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Registry;

use AnujJain\EloquentAgent\Exceptions\ToolException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One Eloquent model that the agent is permitted to read, together with the
 * column rules that constrain it.
 */
class RegisteredModel
{
    /** @var list<string>|null */
    private ?array $resolvedColumns = null;

    /**
     * @param  class-string<Model>  $class
     * @param  list<string>  $columns  Explicit allowlist, or ['*'] for every table column minus $hidden.
     * @param  list<string>  $hidden
     */
    public function __construct(
        public readonly string $alias,
        public readonly string $class,
        public readonly string $description,
        private readonly array $columns,
        private readonly array $hidden,
        public readonly int $maxLimit,
    ) {
    }

    public function instance(): Model
    {
        return new $this->class;
    }

    public function newQuery(): Builder
    {
        return $this->instance()->newQuery();
    }

    public function table(): string
    {
        return $this->instance()->getTable();
    }

    /**
     * Every column the agent may read, filter on, sort by or group by.
     *
     * A model's own $hidden property is honoured on top of the configured
     * deny list, so anything already hidden from JSON serialization stays
     * hidden from the agent without needing to be listed twice.
     *
     * @return list<string>
     */
    public function allowedColumns(): array
    {
        if ($this->resolvedColumns !== null) {
            return $this->resolvedColumns;
        }

        $model = $this->instance();

        $candidates = $this->columns === ['*']
            ? $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable())
            : $this->columns;

        $denied = array_merge($this->hidden, $model->getHidden());

        return $this->resolvedColumns = array_values(array_diff($candidates, $denied));
    }

    /**
     * Column types, where the driver can report them. Falls back to an
     * untyped list on connections that cannot introspect.
     *
     * @return array<string, string>
     */
    public function columnTypes(): array
    {
        $model = $this->instance();
        $schema = $model->getConnection()->getSchemaBuilder();
        $allowed = $this->allowedColumns();

        if (! method_exists($schema, 'getColumns')) {
            return array_fill_keys($allowed, 'unknown');
        }

        $types = [];

        foreach ($schema->getColumns($model->getTable()) as $column) {
            $name = $column['name'] ?? null;

            if (is_string($name) && in_array($name, $allowed, true)) {
                $types[$name] = (string) ($column['type_name'] ?? $column['type'] ?? 'unknown');
            }
        }

        // Configured columns that no longer exist on the table still surface,
        // so a stale config shows up as a visible mismatch rather than a
        // silently missing field.
        foreach ($allowed as $name) {
            $types[$name] ??= 'unknown';
        }

        return $types;
    }

    public function allowsColumn(string $column): bool
    {
        return in_array($column, $this->allowedColumns(), true);
    }

    /**
     * @throws ToolException
     */
    public function assertColumn(string $column): string
    {
        if (! $this->allowsColumn($column)) {
            throw ToolException::columnNotAllowed($this->alias, $column, $this->allowedColumns());
        }

        return $column;
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     *
     * @throws ToolException
     */
    public function assertColumns(array $columns): array
    {
        return array_map(fn (string $column): string => $this->assertColumn($column), $columns);
    }

    public function clampLimit(?int $limit, int $default): int
    {
        $limit ??= $default;

        return max(1, min($limit, $this->maxLimit));
    }
}
