<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent;

/**
 * One tool call the agent made, kept so the caller can audit how an answer
 * was reached.
 */
class AgentStep
{
    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>|null  $result
     */
    public function __construct(
        public readonly string $tool,
        public readonly array $input,
        public readonly bool $ok,
        public readonly ?array $result = null,
        public readonly ?string $error = null,
        public readonly float $durationMs = 0.0,
    ) {
    }

    /**
     * The text handed back to the model as the tool result.
     *
     * Failures are prefixed in the body as well as flagged on the block, so a
     * refusal is unambiguous to the model even if it skims the metadata.
     */
    public function payload(): string
    {
        if (! $this->ok) {
            return 'ERROR: '.($this->error ?? 'unknown error');
        }

        $json = json_encode(
            $this->result ?? [],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );

        return $json === false ? '{}' : $json;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tool' => $this->tool,
            'input' => $this->input,
            'ok' => $this->ok,
            'error' => $this->error,
            'duration_ms' => round($this->durationMs, 1),
        ];
    }
}
