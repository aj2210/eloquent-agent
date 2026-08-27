<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Exceptions;

use RuntimeException;

/**
 * Raised for configuration and wiring problems. Unlike ToolException these
 * are developer errors — they are not fed back to the model.
 */
class AgentException extends RuntimeException
{
    public static function missingApiKey(): self
    {
        return new self(
            'No Anthropic API key configured. Set ANTHROPIC_API_KEY in your '
            .'environment, or publish config/eloquent-agent.php and set "api_key".'
        );
    }

    public static function notAnEloquentModel(string $class): self
    {
        return new self(sprintf(
            'Cannot register "%s": it is not an Eloquent model.',
            $class,
        ));
    }

    public static function duplicateAlias(string $alias): self
    {
        return new self(sprintf(
            'Two models are registered under the alias "%s". Set a distinct '
            .'"alias" for one of them in config/eloquent-agent.php.',
            $alias,
        ));
    }

    public static function noModelsRegistered(): self
    {
        return new self(
            'No models are exposed to the agent. Add at least one entry to the '
            .'"models" array in config/eloquent-agent.php.'
        );
    }
}
