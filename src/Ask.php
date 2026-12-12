<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk;

use DMWebSoft\LaravelAsk\Contracts\Engine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Orchestrates the pipeline: question -> engine (plan) -> validator (allow-list)
 * -> executor (read-only query). This is the single entry point; the
 * {@see Askable} trait is sugar over it.
 */
final class Ask
{
    /** @param list<string> $allowedOperators */
    public function __construct(
        private Engine $engine,
        private PlanValidator $validator,
        private QueryExecutor $executor,
        private array $allowedOperators = PlanValidator::DEFAULT_OPERATORS,
        private int $maxLimit = 100,
    ) {
    }

    /**
     * Answer a question against a model, returning the matching records.
     *
     * @return Collection<int, Model>
     */
    public function run(Model $model, string $question): Collection
    {
        return $this->executor->execute($model, $this->plan($model, $question));
    }

    /**
     * Produce the validated plan for a question without running it — useful for
     * previewing or logging exactly what would be queried.
     */
    public function plan(Model $model, string $question): QueryPlan
    {
        $columns = $this->allowedColumns($model);
        $proposed = $this->engine->plan($question, $columns, $model->getTable());

        return $this->validator->validate($proposed, $columns, $this->allowedOperators, $this->maxLimit);
    }

    /**
     * The columns a question is allowed to touch. A model may declare them
     * explicitly via askableColumns(); otherwise we fall back to its $fillable
     * plus key and timestamp columns. Nothing outside this list is ever queried.
     *
     * @return list<string>
     */
    private function allowedColumns(Model $model): array
    {
        if (method_exists($model, 'askableColumns')) {
            /** @var list<string> $declared */
            $declared = array_values($model->askableColumns());

            return $declared;
        }

        $fillable = $model->getFillable();
        if ($fillable === []) {
            throw new RuntimeException(
                'laravel-ask: model [' . $model::class . '] must define askableColumns() or a non-empty $fillable.'
            );
        }

        $columns = $fillable;
        $columns[] = $model->getKeyName();
        if ($model->usesTimestamps()) {
            $columns[] = (string) $model->getCreatedAtColumn();
            $columns[] = (string) $model->getUpdatedAtColumn();
        }

        return array_values(array_unique(array_filter($columns)));
    }
}
