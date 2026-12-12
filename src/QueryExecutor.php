<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Turns a *validated* plan into a read-only Eloquent query and runs it.
 *
 * Only ever builds a SELECT: where / orderBy / limit / get. It never calls
 * update, delete, or insert, so a question can only ever read data.
 */
final class QueryExecutor
{
    public function __construct(private int $defaultLimit = 50)
    {
    }

    /**
     * @return Collection<int, Model>
     */
    public function execute(Model $model, QueryPlan $plan): Collection
    {
        /** @var Builder<Model> $query */
        $query = $model->newQuery();

        foreach ($plan->filters as $filter) {
            if ($filter['operator'] === 'in' && is_array($filter['value'])) {
                $query->whereIn($filter['column'], $filter['value']);
            } else {
                $query->where($filter['column'], $filter['operator'], $filter['value']);
            }
        }

        if ($plan->orderBy !== null) {
            $query->orderBy($plan->orderBy, $plan->direction);
        }

        $query->limit($plan->limit ?? $this->defaultLimit);

        return $query->get();
    }
}
