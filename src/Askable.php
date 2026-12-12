<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk;

use Illuminate\Support\Collection;

/**
 * Add to any Eloquent model to ask it questions in plain English:
 *
 *   Customer::ask('top 5 customers by total_spent');
 *   Customer::askPlan('churned customers');   // preview the plan, run nothing
 *
 * Optionally declare which columns are queryable (recommended):
 *
 *   public function askableColumns(): array
 *   {
 *       return ['name', 'country', 'status', 'total_spent', 'orders_count'];
 *   }
 */
trait Askable
{
    /**
     * @return Collection<int, \Illuminate\Database\Eloquent\Model>
     */
    public static function ask(string $question): Collection
    {
        return AskManager::instance()->run(new static(), $question);
    }

    public static function askPlan(string $question): QueryPlan
    {
        return AskManager::instance()->plan(new static(), $question);
    }
}
