<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Tests;

use DMWebSoft\LaravelAsk\Exceptions\InvalidQueryPlanException;
use DMWebSoft\LaravelAsk\PlanValidator;
use DMWebSoft\LaravelAsk\QueryPlan;
use PHPUnit\Framework\TestCase;

final class PlanValidatorTest extends TestCase
{
    private PlanValidator $validator;

    /** @var list<string> */
    private array $allowed = ['name', 'total_spent', 'status'];

    protected function setUp(): void
    {
        $this->validator = new PlanValidator();
    }

    public function test_it_passes_a_clean_plan(): void
    {
        $plan = new QueryPlan(
            filters: [['column' => 'total_spent', 'operator' => '>', 'value' => 1000]],
            orderBy: 'total_spent',
            direction: 'desc',
            limit: 5,
        );

        $clean = $this->validator->validate($plan, $this->allowed);

        $this->assertCount(1, $clean->filters);
        $this->assertSame('total_spent', $clean->orderBy);
        $this->assertSame(5, $clean->limit);
    }

    public function test_it_rejects_a_disallowed_column(): void
    {
        $plan = new QueryPlan(
            filters: [['column' => 'password', 'operator' => '=', 'value' => 'x']],
        );

        $this->expectException(InvalidQueryPlanException::class);
        $this->validator->validate($plan, $this->allowed);
    }

    public function test_it_rejects_a_disallowed_operator(): void
    {
        $plan = new QueryPlan(
            filters: [['column' => 'name', 'operator' => 'drop', 'value' => 'x']],
        );

        $this->expectException(InvalidQueryPlanException::class);
        $this->validator->validate($plan, $this->allowed);
    }

    public function test_it_rejects_order_by_a_disallowed_column(): void
    {
        $plan = new QueryPlan(orderBy: 'secret');

        $this->expectException(InvalidQueryPlanException::class);
        $this->validator->validate($plan, $this->allowed);
    }

    public function test_it_caps_the_limit(): void
    {
        $plan = new QueryPlan(limit: 9999);

        $clean = $this->validator->validate($plan, $this->allowed, PlanValidator::DEFAULT_OPERATORS, 100);

        $this->assertSame(100, $clean->limit);
    }
}
