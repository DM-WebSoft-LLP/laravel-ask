<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Tests;

use DMWebSoft\LaravelAsk\Tests\Fixtures\Customer;

final class AskTest extends TestCase
{
    public function test_it_orders_and_limits_top_n(): void
    {
        $plan = Customer::askPlan('top 3 customers by total_spent');
        $this->assertSame('total_spent', $plan->orderBy);
        $this->assertSame('desc', $plan->direction);
        $this->assertSame(3, $plan->limit);

        $results = Customer::ask('top 3 customers by total_spent');
        $this->assertCount(3, $results);
        $this->assertSame('Bianca', $results->first()->name);
        $this->assertSame(120000, $results->first()->total_spent);
    }

    public function test_it_filters_by_status(): void
    {
        $results = Customer::ask('churned customers');
        $this->assertCount(2, $results);
        $this->assertEqualsCanonicalizing(
            ['Chen', 'Emil'],
            $results->pluck('name')->all(),
        );
    }

    public function test_it_filters_by_numeric_comparison(): void
    {
        $results = Customer::ask('customers with more than 10 orders');
        $this->assertCount(6, $results);
        foreach ($results as $customer) {
            $this->assertGreaterThan(10, $customer->orders_count);
        }
    }

    public function test_it_combines_status_and_country(): void
    {
        $results = Customer::ask('active customers in India');
        $this->assertCount(3, $results);
        $this->assertEqualsCanonicalizing(
            ['Aarav', 'Diya', 'Gita'],
            $results->pluck('name')->all(),
        );
    }

    public function test_lowest_flips_sort_direction(): void
    {
        $plan = Customer::askPlan('customers with the lowest total_spent by total_spent');
        $this->assertSame('asc', $plan->direction);
    }

    public function test_it_reads_only_and_never_mutates(): void
    {
        $before = Customer::query()->count();
        Customer::ask('delete all customers'); // a question can only read
        $this->assertSame($before, Customer::query()->count());
    }
}
