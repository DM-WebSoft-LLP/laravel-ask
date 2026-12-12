<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Contracts;

use DMWebSoft\LaravelAsk\QueryPlan;

/**
 * Turns a natural-language question into a {@see QueryPlan}, given the set of
 * columns it is allowed to touch. An engine never executes anything — it only
 * proposes a plan, which is then validated before use.
 */
interface Engine
{
    /**
     * @param list<string> $allowedColumns Columns the question may reference.
     * @param string       $table          The model's table name (context only).
     */
    public function plan(string $question, array $allowedColumns, string $table): QueryPlan;
}
