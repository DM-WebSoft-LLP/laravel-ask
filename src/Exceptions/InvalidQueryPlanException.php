<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when a proposed plan references a column or operator that is not on
 * the allow-list, or otherwise fails validation. The query is never run.
 */
final class InvalidQueryPlanException extends InvalidArgumentException
{
    public static function column(string $column): self
    {
        return new self("Column [{$column}] is not askable on this model.");
    }

    public static function operator(string $operator): self
    {
        return new self("Operator [{$operator}] is not allowed.");
    }
}
