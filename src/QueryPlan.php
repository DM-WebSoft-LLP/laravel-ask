<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk;

/**
 * A structured, intermediate representation of a question.
 *
 * This is deliberately NOT raw SQL. An engine produces a plan, the
 * {@see PlanValidator} checks every field against an allow-list, and only
 * then does {@see QueryExecutor} turn it into a read-only Eloquent query.
 *
 * @phpstan-type Filter array{column: string, operator: string, value: mixed}
 */
final class QueryPlan
{
    /**
     * @param list<Filter> $filters
     */
    public function __construct(
        public array $filters = [],
        public ?string $orderBy = null,
        public string $direction = 'desc',
        public ?int $limit = null,
    ) {
    }

    /**
     * @param array{column: string, operator: string, value: mixed} $filter
     */
    public function addFilter(array $filter): void
    {
        $this->filters[] = $filter;
    }

    /**
     * @return array{filters: list<Filter>, orderBy: string|null, direction: string, limit: int|null}
     */
    public function toArray(): array
    {
        return [
            'filters' => $this->filters,
            'orderBy' => $this->orderBy,
            'direction' => $this->direction,
            'limit' => $this->limit,
        ];
    }
}
