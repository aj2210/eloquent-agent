<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tests;

use AnujJain\EloquentAgent\Exceptions\ToolException;
use AnujJain\EloquentAgent\Tools\QueryTool;

class QueryToolTest extends TestCase
{
    private function tool(int $maxLimit = 5, int $defaultLimit = 20): QueryTool
    {
        return new QueryTool($this->registry($maxLimit), $defaultLimit);
    }

    public function test_it_returns_rows_limited_to_readable_columns(): void
    {
        $result = $this->tool()->handle(['model' => 'Order']);

        $this->assertSame('Order', $result['model']);
        $this->assertCount(4, $result['rows']);

        $row = $result['rows'][0];
        $this->assertArrayHasKey('status', $row);
        $this->assertArrayNotHasKey('card_last4', $row);
        $this->assertArrayNotHasKey('customer_email', $row);
    }

    public function test_it_filters_rows(): void
    {
        $result = $this->tool()->handle([
            'model' => 'Order',
            'columns' => ['id', 'status'],
            'filters' => [
                ['column' => 'status', 'operator' => '=', 'value' => 'paid'],
            ],
        ]);

        $this->assertCount(2, $result['rows']);
        $this->assertSame(['id', 'status'], array_keys($result['rows'][0]));
    }

    public function test_it_supports_in_and_between(): void
    {
        $in = $this->tool()->handle([
            'model' => 'Order',
            'filters' => [['column' => 'status', 'operator' => 'in', 'value' => ['paid', 'pending']]],
        ]);

        $this->assertSame(3, $in['returned']);

        $between = $this->tool()->handle([
            'model' => 'Order',
            'filters' => [['column' => 'total', 'operator' => 'between', 'value' => [50, 150]]],
        ]);

        $this->assertSame(2, $between['returned']);
    }

    public function test_it_sorts(): void
    {
        $result = $this->tool()->handle([
            'model' => 'Order',
            'columns' => ['total'],
            'sort' => ['column' => 'total', 'direction' => 'desc'],
        ]);

        $totals = array_map(static fn (array $row): float => (float) $row['total'], $result['rows']);

        $this->assertSame([250.50, 100.00, 75.25, 10.00], $totals);
    }

    public function test_it_refuses_a_hidden_column_in_the_select_list(): void
    {
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('Column "card_last4" is not readable on Order.');

        $this->tool()->handle([
            'model' => 'Order',
            'columns' => ['id', 'card_last4'],
        ]);
    }

    public function test_it_refuses_a_hidden_column_in_a_filter(): void
    {
        // The interesting case: filtering on a denied column would leak its
        // values through the result set even though the column is never
        // selected.
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('Column "customer_email" is not readable on Order.');

        $this->tool()->handle([
            'model' => 'Order',
            'columns' => ['id'],
            'filters' => [['column' => 'customer_email', 'operator' => 'like', 'value' => 'a@']],
        ]);
    }

    public function test_it_refuses_a_hidden_column_in_a_sort(): void
    {
        // Sorting also leaks ordering information about a denied column.
        $this->expectException(ToolException::class);

        $this->tool()->handle([
            'model' => 'Order',
            'sort' => ['column' => 'card_last4', 'direction' => 'asc'],
        ]);
    }

    public function test_it_refuses_an_unsupported_operator(): void
    {
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('Operator "regexp" is not supported.');

        $this->tool()->handle([
            'model' => 'Order',
            'filters' => [['column' => 'status', 'operator' => 'regexp', 'value' => '.*']],
        ]);
    }

    public function test_between_requires_exactly_two_values(): void
    {
        $this->expectException(ToolException::class);
        $this->expectExceptionMessage('needs exactly two values');

        $this->tool()->handle([
            'model' => 'Order',
            'filters' => [['column' => 'total', 'operator' => 'between', 'value' => [1]]],
        ]);
    }

    public function test_it_clamps_the_limit_and_reports_truncation(): void
    {
        $result = $this->tool(maxLimit: 2)->handle([
            'model' => 'Order',
            'limit' => 100,
        ]);

        $this->assertCount(2, $result['rows']);
        $this->assertSame(2, $result['returned']);
        $this->assertTrue($result['truncated']);
    }

    public function test_it_does_not_flag_truncation_when_everything_fits(): void
    {
        $result = $this->tool(maxLimit: 50)->handle(['model' => 'Order']);

        $this->assertSame(4, $result['returned']);
        $this->assertFalse($result['truncated']);
    }
}
