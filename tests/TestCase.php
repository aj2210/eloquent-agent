<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tests;

use AnujJain\EloquentAgent\EloquentAgentServiceProvider;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Tests\Fixtures\Order;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->decimal('total', 10, 2);
            $table->string('customer_email');
            $table->string('card_last4')->nullable();
            $table->timestamps();
        });

        Order::insert([
            ['status' => 'paid', 'total' => 100.00, 'customer_email' => 'a@example.com', 'card_last4' => '4242'],
            ['status' => 'paid', 'total' => 250.50, 'customer_email' => 'b@example.com', 'card_last4' => '1881'],
            ['status' => 'refunded', 'total' => 75.25, 'customer_email' => 'c@example.com', 'card_last4' => '0002'],
            ['status' => 'pending', 'total' => 10.00, 'customer_email' => 'd@example.com', 'card_last4' => null],
        ]);
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [EloquentAgentServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('eloquent-agent.api_key', 'test-key-not-used');
    }

    /**
     * A registry exposing the fixture Order model, with card_last4 denied by
     * config and customer_email denied by the model's own $hidden.
     */
    protected function registry(int $maxLimit = 5): ModelRegistry
    {
        return new ModelRegistry([
            Order::class => [
                'description' => 'Customer orders, one row per checkout.',
                'columns' => ['*'],
                'hidden' => ['card_last4'],
                'max_limit' => $maxLimit,
            ],
        ]);
    }
}
