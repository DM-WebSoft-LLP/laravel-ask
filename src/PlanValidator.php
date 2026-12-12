<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk;

use DMWebSoft\LaravelAsk\Exceptions\InvalidQueryPlanException;

/**
 * The safety gate. Every field of a proposed plan is checked against an
 * allow-list before the plan is allowed near the database. Anything that
 * references an unknown column or a disallowed operator is rejected — the
 * query is never built, let alone run.
 */
final class PlanValidator
{
    /** Operators an engine is permitted to use. */
    public const DEFAULT_OPERATORS = ['=', '!=', '>', '<', '>=', '<=', 'like', 'in'];

    /**
     * @param list<string> $allowedColumns
     * @param list<string> $allowedOperators
     */
    public function validate(
        QueryPlan $plan,
        array $allowedColumns,
        array $allowedOperators = self::DEFAULT_OPERATORS,
        int $maxLimit = 100,
    ): QueryPlan {
        $clean = new QueryPlan();

        foreach ($plan->filters as $filter) {
            $column = $filter['column'] ?? '';
            $operator = strtolower((string) ($filter['operator'] ?? '='));

            if (! in_array($column, $allowedColumns, true)) {
                throw InvalidQueryPlanException::column((string) $column);
            }
            if (! in_array($operator, $allowedOperators, true)) {
                throw InvalidQueryPlanException::operator($operator);
            }

            $clean->addFilter([
                'column' => $column,
                'operator' => $operator,
                'value' => $filter['value'] ?? null,
            ]);
        }

        if ($plan->orderBy !== null) {
            if (! in_array($plan->orderBy, $allowedColumns, true)) {
                throw InvalidQueryPlanException::column($plan->orderBy);
            }
            $clean->orderBy = $plan->orderBy;
        }

        $clean->direction = strtolower($plan->direction) === 'asc' ? 'asc' : 'desc';

        if ($plan->limit !== null) {
            $clean->limit = max(1, min($plan->limit, $maxLimit));
        }

        return $clean;
    }
}
