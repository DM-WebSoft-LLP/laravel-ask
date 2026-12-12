<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Tests;

use DMWebSoft\LaravelAsk\Engines\MockEngine;
use PHPUnit\Framework\TestCase;

final class MockEngineTest extends TestCase
{
    /** @var list<string> */
    private array $columns = ['name', 'country', 'status', 'total_spent', 'orders_count'];

    public function test_it_reads_top_n_and_order(): void
    {
        $plan = (new MockEngine())->plan('top 5 customers by total_spent', $this->columns, 'customers');

        $this->assertSame(5, $plan->limit);
        $this->assertSame('total_spent', $plan->orderBy);
        $this->assertSame('desc', $plan->direction);
    }

    public function test_it_builds_a_numeric_filter(): void
    {
        $plan = (new MockEngine())->plan('customers with more than 20 orders', $this->columns, 'customers');

        $this->assertCount(1, $plan->filters);
        $this->assertSame('orders_count', $plan->filters[0]['column']);
        $this->assertSame('>', $plan->filters[0]['operator']);
        $this->assertSame(20, $plan->filters[0]['value']);
    }

    public function test_it_maps_a_status_word(): void
    {
        $plan = (new MockEngine())->plan('all churned customers', $this->columns, 'customers');

        $this->assertCount(1, $plan->filters);
        $this->assertSame('status', $plan->filters[0]['column']);
        $this->assertSame('churned', $plan->filters[0]['value']);
    }

    public function test_it_ignores_unknown_columns(): void
    {
        // "salary" is not an allowed column, so no filter should be produced.
        $plan = (new MockEngine())->plan('employees with salary over 5000', $this->columns, 'customers');

        $this->assertSame([], $plan->filters);
    }
}
