<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Engines;

use DMWebSoft\LaravelAsk\Contracts\Engine;
use DMWebSoft\LaravelAsk\QueryPlan;
use RuntimeException;

/**
 * Real natural-language understanding via Anthropic's Claude. It asks the model
 * to return ONLY a strict JSON query plan over the allowed columns — never SQL.
 * Whatever it returns is still run through the {@see \DMWebSoft\LaravelAsk\PlanValidator}
 * before any query is built, so a bad or adversarial response cannot reach the DB.
 *
 * Requires an API key; keep the MockEngine as the default for offline use.
 */
final class ClaudeEngine implements Engine
{
    public function __construct(
        private string $apiKey,
        private string $model = 'claude-sonnet-5-5',
        private int $maxTokens = 1024,
        private string $endpoint = 'https://api.anthropic.com/v1/messages',
    ) {
        if ($this->apiKey === '') {
            throw new RuntimeException('laravel-ask: ClaudeEngine requires an Anthropic API key.');
        }
    }

    /** @param list<string> $allowedColumns */
    public function plan(string $question, array $allowedColumns, string $table): QueryPlan
    {
        $system = 'You translate a question into a JSON query plan for a database table. '
            . 'Respond with ONLY a JSON object, no prose. Schema: '
            . '{"filters":[{"column":string,"operator":one of =,!=,>,<,>=,<=,like,in,"value":any}],'
            . '"orderBy":string|null,"direction":"asc"|"desc","limit":int|null}. '
            . 'Use ONLY these columns: ' . implode(', ', $allowedColumns) . '. '
            . 'Never invent columns. Never write SQL.';

        $user = 'Table: ' . $table . "\nQuestion: " . $question;

        $raw = $this->request($system, $user);

        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($this->extractJson($raw), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('laravel-ask: could not parse a plan from the model response.');
        }

        return $this->toPlan($decoded);
    }

    /** @param array<string, mixed> $data */
    private function toPlan(array $data): QueryPlan
    {
        $plan = new QueryPlan();

        $filters = $data['filters'] ?? [];
        if (is_array($filters)) {
            foreach ($filters as $filter) {
                if (is_array($filter) && isset($filter['column'], $filter['operator'])) {
                    $plan->addFilter([
                        'column' => (string) $filter['column'],
                        'operator' => (string) $filter['operator'],
                        'value' => $filter['value'] ?? null,
                    ]);
                }
            }
        }

        $plan->orderBy = isset($data['orderBy']) && is_string($data['orderBy']) ? $data['orderBy'] : null;
        $plan->direction = (($data['direction'] ?? 'desc') === 'asc') ? 'asc' : 'desc';
        $plan->limit = isset($data['limit']) && is_numeric($data['limit']) ? (int) $data['limit'] : null;

        return $plan;
    }

    private function extractJson(string $text): string
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end < $start) {
            return $text;
        }

        return substr($text, $start, $end - $start + 1);
    }

    private function request(string $system, string $user): string
    {
        $payload = json_encode([
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => $user]],
        ], JSON_THROW_ON_ERROR);

        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            throw new RuntimeException('laravel-ask: failed to initialise HTTP request.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'content-type: application/json',
                'x-api-key: ' . $this->apiKey,
                'anthropic-version: 2023-06-01',
            ],
        ]);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (! is_string($response)) {
            throw new RuntimeException('laravel-ask: request failed: ' . $error);
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('laravel-ask: Anthropic API returned HTTP ' . $status . ': ' . $response);
        }

        /** @var array<string, mixed>|null $body */
        $body = json_decode($response, true);
        $text = $body['content'][0]['text'] ?? null;
        if (! is_string($text)) {
            throw new RuntimeException('laravel-ask: unexpected API response shape.');
        }

        return $text;
    }
}
