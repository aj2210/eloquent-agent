<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent;

use Anthropic\Client;
use AnujJain\EloquentAgent\Commands\AskCommand;
use AnujJain\EloquentAgent\Exceptions\AgentException;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

class EloquentAgentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/eloquent-agent.php', 'eloquent-agent');

        $this->app->singleton(ModelRegistry::class, fn (Application $app): ModelRegistry => new ModelRegistry(
            (array) $app['config']->get('eloquent-agent.models', []),
        ));

        // Resolved lazily so a missing key only fails when the agent is
        // actually used, not on every boot of an app that has the package
        // installed but not yet configured.
        $this->app->singleton(Client::class, function (Application $app): Client {
            $key = $app['config']->get('eloquent-agent.api_key');

            if (! is_string($key) || trim($key) === '') {
                throw AgentException::missingApiKey();
            }

            return new Client(apiKey: $key);
        });

        $this->app->singleton(Agent::class, fn (Application $app): Agent => new Agent(
            client: $app->make(Client::class),
            registry: $app->make(ModelRegistry::class),
            logger: $this->logger($app),
            config: (array) $app['config']->get('eloquent-agent', []),
        ));
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/eloquent-agent.php' => $this->app->configPath('eloquent-agent.php'),
        ], 'eloquent-agent-config');

        $this->commands([AskCommand::class]);
    }

    /**
     * @return list<string>
     */
    public function provides(): array
    {
        return [Agent::class, ModelRegistry::class, Client::class];
    }

    private function logger(Application $app): LoggerInterface
    {
        $manager = $app->make('log');
        $channel = $app['config']->get('eloquent-agent.log_channel');

        return is_string($channel) && $channel !== ''
            ? $manager->channel($channel)
            : $manager;
    }
}
