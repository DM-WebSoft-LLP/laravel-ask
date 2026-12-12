<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Engines;

use DMWebSoft\LaravelAsk\Contracts\Engine;
use DMWebSoft\LaravelAsk\QueryPlan;

/**
 * A deterministic, offline engine. It parses a question with simple heuristics
 * (no network, no API key) and is the default so the package works out of the
 * box and tests stay fast. For real natural-language understanding, swap in the
 * {@see ClaudeEngine}. Every plan it produces still goes through the validator.
 */
final class MockEngine implements Engine
{
    private const ASC_WORDS = ['lowest', 'least', 'bottom', 'cheapest', 'smallest', 'oldest', 'ascending', 'fewest'];

    /** Enum-like values commonly stored in a "status" column. */
    private const STATUS_WORDS = ['active', 'inactive', 'churned', 'paid', 'unpaid', 'pending', 'completed', 'cancelled', 'refunded'];

    /** @param list<string> $allowedColumns */
    public function plan(string $question, array $allowedColumns, string $table): QueryPlan
    {
        $plan = new QueryPlan();
        $q = strtolower($question);

        // limit — only from an explicit "top/first/last N"
        if (preg_match('/\b(?:top|first|last)\s+(\d+)/', $q, $m) === 1) {
            $plan->limit = (int) $m[1];
        }

        // direction
        foreach (self::ASC_WORDS as $word) {
            if (str_contains($q, $word)) {
                $plan->direction = 'asc';
                break;
            }
        }

        // order by — "by <column>"
        if (preg_match('/\bby\s+([a-z_]+)/', $q, $m) === 1) {
            $col = $this->matchColumn($m[1], $allowedColumns);
            if ($col !== null) {
                $plan->orderBy = $col;
            }
        }

        // numeric comparison filter
        $pattern = '/(more than|greater than|at least|at most|less than|fewer than|over|above|under|below|>=|<=|>|<)\s*[₹$]?\s*([\d,]+)\s*([a-z_]+)?/i';
        if (preg_match($pattern, $question, $m) === 1) {
            $operator = $this->operatorFor(strtolower($m[1]));
            $value = (int) str_replace(',', '', $m[2]);
            $column = isset($m[3]) ? $this->matchColumn($m[3], $allowedColumns) : null;
            $column ??= $this->firstMentionedColumn($q, $allowedColumns);
            if ($column !== null) {
                $plan->addFilter(['column' => $column, 'operator' => $operator, 'value' => $value]);
                if ($plan->orderBy === null) {
                    $plan->orderBy = $column;
                }
            }
        }

        // status equality
        if (in_array('status', $allowedColumns, true)) {
            foreach (self::STATUS_WORDS as $word) {
                if (preg_match('/\b' . $word . '\b/', $q) === 1) {
                    $plan->addFilter(['column' => 'status', 'operator' => '=', 'value' => $word]);
                    break;
                }
            }
        }

        // "in <Place>" for a country/city/region column
        foreach (['country', 'city', 'region', 'state'] as $geo) {
            if (in_array($geo, $allowedColumns, true)
                && preg_match('/\bin\s+([A-Z][A-Za-z]+)/', $question, $m) === 1) {
                $plan->addFilter(['column' => $geo, 'operator' => '=', 'value' => $m[1]]);
                break;
            }
        }

        return $plan;
    }

    private function operatorFor(string $phrase): string
    {
        return match ($phrase) {
            'at least', '>=' => '>=',
            'at most', '<=' => '<=',
            'less than', 'fewer than', 'under', 'below', '<' => '<',
            default => '>',
        };
    }

    /** @param list<string> $cols */
    private function firstMentionedColumn(string $question, array $cols): ?string
    {
        foreach (preg_split('/[^a-z_]+/', strtolower($question)) ?: [] as $word) {
            if ($word === '') {
                continue;
            }
            $match = $this->matchColumn($word, $cols);
            if ($match !== null) {
                return $match;
            }
        }
        return null;
    }

    /** @param list<string> $cols */
    private function matchColumn(string $word, array $cols): ?string
    {
        $word = strtolower(trim($word));
        if ($word === '') {
            return null;
        }
        foreach ($cols as $c) {
            if (strtolower($c) === $word) {
                return $c;
            }
        }
        $alt = str_ends_with($word, 's') ? substr($word, 0, -1) : $word . 's';
        foreach ($cols as $c) {
            if (strtolower($c) === $alt) {
                return $c;
            }
        }
        if (strlen($word) >= 3) {
            foreach ($cols as $c) {
                $lc = strtolower($c);
                if (str_contains($lc, $word) || str_contains($lc, $alt)) {
                    return $c;
                }
            }
        }
        return null;
    }
}
