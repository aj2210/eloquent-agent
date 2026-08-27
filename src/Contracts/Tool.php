<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Contracts;

interface Tool
{
    /**
     * The tool name exposed to the model. Must be unique and stable — it is
     * part of the cached prompt prefix.
     */
    public function name(): string;

    /**
     * What the tool does, written for the model rather than for a developer.
     */
    public function description(): string;

    /**
     * JSON Schema for the tool's input object.
     *
     * @return array<string, mixed>
     */
    public function schema(): array;

    /**
     * Execute the tool. The return value is JSON-encoded and handed back to
     * the model as a tool result.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function handle(array $input): array;
}
