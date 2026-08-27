<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tests;

use AnujJain\EloquentAgent\Agent;
use AnujJain\EloquentAgent\Contracts\Tool;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Tests\Fixtures\Order;
use AnujJain\EloquentAgent\Tools\AggregateTool;
use AnujJain\EloquentAgent\Tools\DescribeModelTool;
use AnujJain\EloquentAgent\Tools\ListModelsTool;
use AnujJain\EloquentAgent\Tools\QueryTool;

class WiringTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('eloquent-agent.models', [
            Order::class => ['description' => 'Customer orders.'],
        ]);
    }

    public function test_the_container_resolves_the_agent(): void
    {
        $this->assertInstanceOf(Agent::class, $this->app->make(Agent::class));
    }

    public function test_the_registry_is_built_from_config(): void
    {
        $registry = $this->app->make(ModelRegistry::class);

        $this->assertSame(['Order'], $registry->aliases());
        $this->assertSame('Customer orders.', $registry->get('Order')->description);
    }

    public function test_the_console_command_is_registered(): void
    {
        $this->assertArrayHasKey('agent:ask', $this->app[\Illuminate\Contracts\Console\Kernel::class]->all());
    }

    /**
     * The tool definitions are sent verbatim to the API, so a malformed
     * schema fails the whole request rather than one tool call.
     */
    public function test_every_tool_definition_is_well_formed(): void
    {
        $registry = $this->registry();

        /** @var list<Tool> $tools */
        $tools = [
            new ListModelsTool($registry),
            new DescribeModelTool($registry),
            new QueryTool($registry, 20),
            new AggregateTool($registry),
        ];

        foreach ($tools as $tool) {
            $name = $tool->name();

            $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $name);
            $this->assertNotSame('', $tool->description(), "{$name} has no description");

            $schema = $tool->schema();
            $this->assertSame('object', $schema['type'] ?? null, "{$name} schema is not an object");
            $this->assertArrayHasKey('properties', $schema, "{$name} schema has no properties");

            $encoded = json_encode($schema);
            $this->assertIsString($encoded, "{$name} schema is not JSON-encodable");
            $this->assertStringStartsWith('{', $encoded);
        }
    }

    public function test_tool_names_are_unique(): void
    {
        $registry = $this->registry();

        $names = array_map(
            static fn (Tool $tool): string => $tool->name(),
            [
                new ListModelsTool($registry),
                new DescribeModelTool($registry),
                new QueryTool($registry, 20),
                new AggregateTool($registry),
            ],
        );

        $this->assertSame($names, array_unique($names));
    }
}
