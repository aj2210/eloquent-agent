<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tests;

use AnujJain\EloquentAgent\Exceptions\AgentException;
use AnujJain\EloquentAgent\Exceptions\ToolException;
use AnujJain\EloquentAgent\Registry\ModelRegistry;
use AnujJain\EloquentAgent\Tests\Fixtures\Order;
use stdClass;

class ModelRegistryTest extends TestCase
{
    public function test_it_defaults_the_alias_to_the_class_basename(): void
    {
        $this->assertSame(['Order'], $this->registry()->aliases());
    }

    public function test_it_honours_an_explicit_alias(): void
    {
        $registry = new ModelRegistry([
            Order::class => ['alias' => 'Purchase'],
        ]);

        $this->assertTrue($registry->has('Purchase'));
        $this->assertFalse($registry->has('Order'));
    }

    public function test_wildcard_columns_exclude_both_config_hidden_and_model_hidden(): void
    {
        $columns = $this->registry()->get('Order')->allowedColumns();

        $this->assertContains('status', $columns);
        $this->assertContains('total', $columns);

        // Denied in config.
        $this->assertNotContains('card_last4', $columns);

        // Denied by the model's own $hidden property.
        $this->assertNotContains('customer_email', $columns);
    }

    public function test_an_explicit_column_list_is_not_widened_by_the_table(): void
    {
        $registry = new ModelRegistry([
            Order::class => ['columns' => ['id', 'status']],
        ]);

        $this->assertSame(['id', 'status'], $registry->get('Order')->allowedColumns());
    }

    public function test_unknown_models_report_what_is_available(): void
    {
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('Unknown model "Invoice". Available models: Order.');

        $this->registry()->get('Invoice');
    }

    public function test_it_rejects_classes_that_are_not_eloquent_models(): void
    {
        $this->expectException(AgentException::class);

        new ModelRegistry([stdClass::class => []]);
    }

    public function test_it_rejects_duplicate_aliases(): void
    {
        $this->expectException(AgentException::class);

        (new ModelRegistry())
            ->register(Order::class)
            ->register(Order::class);
    }

    public function test_limits_are_clamped_to_the_configured_ceiling(): void
    {
        $model = $this->registry(maxLimit: 5)->get('Order');

        $this->assertSame(5, $model->clampLimit(999, 20));
        $this->assertSame(3, $model->clampLimit(3, 20));
        $this->assertSame(5, $model->clampLimit(null, 20));
        $this->assertSame(1, $model->clampLimit(0, 20));
    }
}
