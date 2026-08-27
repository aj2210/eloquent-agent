<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Commands;

use AnujJain\EloquentAgent\Agent;
use AnujJain\EloquentAgent\AgentStep;
use AnujJain\EloquentAgent\Exceptions\AgentException;
use Illuminate\Console\Command;

class AskCommand extends Command
{
    protected $signature = 'agent:ask
                            {question : The question to ask, in plain English}
                            {--steps : Show each tool call the agent made}
                            {--json : Output the full response as JSON}';

    protected $description = "Ask a question about your application's data";

    public function handle(Agent $agent): int
    {
        $question = trim((string) $this->argument('question'));

        if ($question === '') {
            $this->error('Ask an actual question.');

            return self::FAILURE;
        }

        try {
            $response = $agent->ask($question);
        } catch (AgentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line((string) json_encode($response->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->newLine();
        $this->line($response->answer);
        $this->newLine();

        if ($this->option('steps') && $response->steps !== []) {
            $this->components->twoColumnDetail('<fg=gray>tool</>', '<fg=gray>outcome</>');

            foreach ($response->steps as $step) {
                $this->components->twoColumnDetail(
                    $step->tool,
                    $this->outcome($step),
                );
            }

            $this->newLine();
        }

        if ($response->budgetExhausted) {
            $this->components->warn(
                'The agent used its full tool budget. The answer may be incomplete — '
                .'raise "max_steps" in config/eloquent-agent.php if this happens often.'
            );
        }

        return self::SUCCESS;
    }

    private function outcome(AgentStep $step): string
    {
        $duration = sprintf('%.0fms', $step->durationMs);

        return $step->ok
            ? "<fg=green>ok</> <fg=gray>{$duration}</>"
            : "<fg=red>refused</> <fg=gray>{$step->error}</>";
    }
}
