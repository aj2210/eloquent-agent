<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tests;

use AnujJain\EloquentAgent\Exceptions\ToolException;
use AnujJain\EloquentAgent\Tools\AggregateTool;

class AggregateToolTest extends TestCase
{
    private function tool(): AggregateTool
    {
        return new AggregateTool($this->registry());
    }

    public function test_it_counts(): void
    {
        $result = $this->tool()->handle([
            'model' => 'Order',
            'function' => 'count',
        ]);

        $this->assertSame(4, $result['value']);
        $this->assertNull($result['column']);
    }

    public function test_it_sums_with_a_filter(): void
    {
        $result = $this->tool()->handle([
            'model' => 'Order',
            'function' => 'sum',
            'column' => 'total',
            'filters' => [['column' => 'status', 'operator' => '=', 'value' => 'paid']],
        ]);

        $this->assertEqualsWithDelta(350.50, (float) $result['value'], 0.001);
    }

    public function test_it_groups(): void
    {
        $result = $this->tool()->handle([
            'model' => 'Order',
            'function' => 'count',
            'group_by' => 'status',
        ]);

        $counts = [];

        foreach ($result['groups'] as $group) {
            $counts[$group['group']] = (int) $group['value'];
        }

        $this->assertSame(['paid' => 2, 'pending' => 1, 'refunded' => 1], $counts);
        $this->assertSame('status', $result['group_by']);
    }

    public function test_it_groups_a_sum(): void
    {
        $result = $this->tool()->handle([
            'model' => 'Order',
            'function' => 'sum',
            'column' => 'total',
            'group_by' => 'status',
        ]);

        $sums = [];

        foreach ($result['groups'] as $group) {
            $sums[$group['group']] = (float) $group['value'];
        }

        $this->assertEqualsWithDelta(350.50, $sums['paid'], 0.001);
        $this->assertEqualsWithDelta(75.25, $sums['refunded'], 0.001);
    }

    public function test_it_refuses_to_aggregate_a_hidden_column(): void
    {
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('Column "card_last4" is not readable on Order.');

        $this->tool()->handle([
            'model' => 'Order',
            'function' => 'max',
            'column' => 'card_last4',
        ]);
    }

    public function test_it_refuses_to_group_by_a_hidden_column(): void
    {
        // Grouping by a denied column enumerates its distinct values.
        $this->expectException(ToolException::class);

        $this->tool()->handle([
            'model' => 'Order',
            'function' => 'count',
            'group_by' => 'customer_email',
        ]);
    }

    public function test_it_refuses_an_unknown_function(): void
    {
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('Aggregate function "median" is not supported.');

        $this->tool()->handle([
            'model' => 'Order',
            'function' => 'median',
            'column' => 'total',
        ]);
    }

    public function test_it_requires_a_column_for_non_count_functions(): void
    {
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('Missing required argument "column".');

        $this->tool()->handle([
            'model' => 'Order',
            'function' => 'avg',
        ]);
    }
}
