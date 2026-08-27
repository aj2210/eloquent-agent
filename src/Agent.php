<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent;

use Anthropic\Client;
use Anthropic\Messages\ToolUseBlock;
use AnujJain\EloquentAgent\Contracts\Tool;
use AnujJain\EloquentAgent\Exceptions\AgentException;
use AnujJain\EloquentAgent\Exceptions\ToolException;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Tools\AggregateTool;
use AnujJain\EloquentAgent\Tools\DescribeModelTool;
use AnujJain\EloquentAgent\Tools\ListModelsTool;
use AnujJain\EloquentAgent\Tools\QueryTool;
use Psr\Log\LoggerInterface;

class Agent
{
    /** @var array<string, Tool>|null */
    private ?array $tools = null;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly Client $client,
        private readonly ModelRegistry $registry,
        private readonly LoggerInterface $logger,
        private readonly array $config,
    ) {
    }

    public function ask(string $question): AgentResponse
    {
        if ($this->registry->isEmpty()) {
            throw AgentException::noModelsRegistered();
        }

        $definitions = $this->definitions();
        $messages = [['role' => 'user', 'content' => $question]];

        /** @var list<AgentStep> $steps */
        $steps = [];
        $maxSteps = max(1, (int) ($this->config['max_steps'] ?? 8));
        $used = 0;
        $exhausted = false;

        $response = $this->send($messages, $definitions);

        while ($response->stopReason === 'tool_use') {
            $results = [];

            foreach ($response->content as $block) {
                if (! $block instanceof ToolUseBlock) {
                    continue;
                }

                $step = $this->run($block->name, is_array($block->input) ? $block->input : []);
                $steps[] = $step;

                $results[] = [
                    'type' => 'tool_result',
                    'toolUseID' => $block->id,
                    'content' => $step->payload(),
                    'isError' => ! $step->ok,
                ];
            }

            // stop_reason said tool_use but no tool_use block was present.
            // Nothing to answer with — bail rather than loop forever.
            if ($results === []) {
                break;
            }

            $used++;

            if ($used >= $maxSteps) {
                $exhausted = true;
                $results[] = [
                    'type' => 'text',
                    'text' => 'You have now used the entire tool budget for this question. '
                        .'Answer using only what you have already retrieved, and state plainly '
                        .'what you were unable to determine.',
                ];
            }

            $messages[] = ['role' => 'assistant', 'content' => $response->content];
            $messages[] = ['role' => 'user', 'content' => $results];

            $response = $this->send($messages, $definitions);

            if ($exhausted) {
                break;
            }
        }

        $answer = $this->textOf($response);

        if ($answer === '' && $exhausted) {
            $answer = 'I ran out of tool steps before I could answer that. '
                .'Try narrowing the question, or raise "max_steps" in config/eloquent-agent.php.';
        }

        return new AgentResponse(
            answer: $answer,
            steps: $steps,
            model: (string) ($this->config['model'] ?? ''),
            stopReason: (string) $response->stopReason,
            budgetExhausted: $exhausted,
        );
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function run(string $name, array $input): AgentStep
    {
        $started = hrtime(true);
        $tool = $this->tools()[$name] ?? null;

        if ($tool === null) {
            return new AgentStep(
                tool: $name,
                input: $input,
                ok: false,
                error: sprintf('Unknown tool "%s". Available tools: %s.', $name, implode(', ', array_keys($this->tools()))),
                durationMs: $this->elapsed($started),
            );
        }

        try {
            $result = $tool->handle($input);
            $step = new AgentStep(
                tool: $name,
                input: $input,
                ok: true,
                result: $result,
                durationMs: $this->elapsed($started),
            );
        } catch (ToolException $e) {
            // Expected: the model asked for something outside the allowlist.
            // Hand the reason back so it can correct itself.
            $step = new AgentStep(
                tool: $name,
                input: $input,
                ok: false,
                error: $e->getMessage(),
                durationMs: $this->elapsed($started),
            );
        }

        $this->logger->info('eloquent-agent.tool_call', $step->toArray());

        return $step;
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     */
    private function send(array $messages, array $tools): mixed
    {
        $params = [
            'model' => (string) ($this->config['model'] ?? 'claude-opus-5'),
            'maxTokens' => (int) ($this->config['max_tokens'] ?? 8000),
            'system' => $this->systemPrompt(),
            'messages' => $messages,
            'tools' => $tools,
        ];

        $effort = $this->config['effort'] ?? null;

        if (is_string($effort) && $effort !== '') {
            $params['outputConfig'] = ['effort' => $effort];
        }

        return $this->client->messages->create(...$params);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function definitions(): array
    {
        return array_values(array_map(fn (Tool $tool): array => [
            'name' => $tool->name(),
            'description' => $tool->description(),
            'inputSchema' => $tool->schema(),
        ], $this->tools()));
    }

    /**
     * @return array<string, Tool>
     */
    private function tools(): array
    {
        if ($this->tools !== null) {
            return $this->tools;
        }

        $tools = [
            new ListModelsTool($this->registry),
            new DescribeModelTool($this->registry),
            new QueryTool($this->registry, (int) ($this->config['default_limit'] ?? 20)),
            new AggregateTool($this->registry),
        ];

        $keyed = [];

        foreach ($tools as $tool) {
            $keyed[$tool->name()] = $tool;
        }

        return $this->tools = $keyed;
    }

    private function systemPrompt(): string
    {
        $models = [];

        foreach ($this->registry->all() as $model) {
            $models[] = sprintf(
                '- %s: %s',
                $model->alias,
                $model->description !== '' ? $model->description : 'no description provided',
            );
        }

        return implode("\n", [
            "You answer questions about a Laravel application's data by calling the provided tools.",
            '',
            'Models you can read:',
            implode("\n", $models),
            '',
            'Rules:',
            '- The tools are your only access to the data. You cannot create, update or delete anything.',
            '- Use aggregate_records when the question asks for a number — how many, how much, the average, '
                .'or a breakdown per something. Use query_records only when the actual rows matter.',
            '- If a model or column is refused, do not retry the same call. Call list_models or '
                .'describe_model to find what is actually readable, then adjust.',
            '- Some columns are deliberately hidden. If the question needs one of those, say it is not '
                .'available rather than approximating it from something else.',
            '- Never invent model names, column names or values. Report only what the tools returned.',
            '- Answer in plain language and include the figures you found.',
        ]);
    }

    private function textOf(mixed $response): string
    {
        $parts = [];

        foreach ($response->content as $block) {
            if ($block->type === 'text') {
                $parts[] = $block->text;
            }
        }

        return trim(implode("\n", $parts));
    }

    private function elapsed(int|float $startedAt): float
    {
        return (hrtime(true) - $startedAt) / 1_000_000;
    }
}
