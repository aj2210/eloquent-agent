<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Registry;

use AnujJain\EloquentAgent\Exceptions\AgentException;
use AnujJain\EloquentAgent\Exceptions\ToolException;
use Illuminate\Database\Eloquent\Model;

/**
 * The allowlist. The agent can reach exactly the models registered here and
 * nothing else — there is no wildcard, and no discovery of unregistered
 * tables.
 */
class ModelRegistry
{
    /** @var array<string, RegisteredModel> */
    private array $models = [];

    /**
     * @param  array<class-string<Model>, array<string, mixed>>  $config
     */
    public function __construct(array $config = [])
    {
        foreach ($config as $class => $options) {
            $this->register($class, is_array($options) ? $options : []);
        }
    }

    /**
     * @param  class-string<Model>  $class
     * @param  array<string, mixed>  $options
     */
    public function register(string $class, array $options = []): self
    {
        if (! is_subclass_of($class, Model::class)) {
            throw AgentException::notAnEloquentModel($class);
        }

        $alias = (string) ($options['alias'] ?? class_basename($class));

        if (isset($this->models[$alias])) {
            throw AgentException::duplicateAlias($alias);
        }

        $this->models[$alias] = new RegisteredModel(
            alias: $alias,
            class: $class,
            description: (string) ($options['description'] ?? ''),
            columns: array_values((array) ($options['columns'] ?? ['*'])),
            hidden: array_values((array) ($options['hidden'] ?? [])),
            maxLimit: (int) ($options['max_limit'] ?? 100),
        );

        return $this;
    }

    /**
     * @throws ToolException
     */
    public function get(string $alias): RegisteredModel
    {
        return $this->models[$alias]
            ?? throw ToolException::unknownModel($alias, $this->aliases());
    }

    public function has(string $alias): bool
    {
        return isset($this->models[$alias]);
    }

    /**
     * @return array<string, RegisteredModel>
     */
    public function all(): array
    {
        return $this->models;
    }

    /**
     * @return list<string>
     */
    public function aliases(): array
    {
        return array_keys($this->models);
    }

    public function isEmpty(): bool
    {
        return $this->models === [];
    }
}
