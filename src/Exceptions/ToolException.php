<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Exceptions;

use RuntimeException;

/**
 * Raised when the model asks for something the registry does not permit.
 *
 * These are expected during normal operation — the model cannot see the
 * allowlist until it tries. The message is fed back to the model as a tool
 * result so it can correct itself, which means it must be specific and
 * actionable, and must never leak the value of a denied column.
 */
class ToolException extends RuntimeException
{
    /**
     * @param  list<string>  $available
     */
    public static function unknownModel(string $alias, array $available): self
    {
        return new self(sprintf(
            'Unknown model "%s". Available models: %s.',
            $alias,
            $available === [] ? '(none registered)' : implode(', ', $available),
        ));
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function columnNotAllowed(string $model, string $column, array $allowed): self
    {
        return new self(sprintf(
            'Column "%s" is not readable on %s. Readable columns: %s.',
            $column,
            $model,
            $allowed === [] ? '(none)' : implode(', ', $allowed),
        ));
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function operatorNotAllowed(string $operator, array $allowed): self
    {
        return new self(sprintf(
            'Operator "%s" is not supported. Supported operators: %s.',
            $operator,
            implode(', ', $allowed),
        ));
    }

    public static function invalidFilter(string $reason): self
    {
        return new self('Invalid filter: '.$reason);
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function aggregateNotAllowed(string $function, array $allowed): self
    {
        return new self(sprintf(
            'Aggregate function "%s" is not supported. Supported: %s.',
            $function,
            implode(', ', $allowed),
        ));
    }

    public static function missingArgument(string $argument): self
    {
        return new self(sprintf('Missing required argument "%s".', $argument));
    }
}
