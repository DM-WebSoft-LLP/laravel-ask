<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk;

use DMWebSoft\LaravelAsk\Contracts\Engine;
use DMWebSoft\LaravelAsk\Engines\ClaudeEngine;
use DMWebSoft\LaravelAsk\Engines\MockEngine;
use Illuminate\Support\ServiceProvider;

final class AskServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ask.php', 'ask');

        $this->app->singleton(Ask::class, function ($app): Ask {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('ask');

            $ask = new Ask(
                $this->makeEngine($config),
                new PlanValidator(),
                new QueryExecutor((int) ($config['default_limit'] ?? 50)),
                $this->operators($config),
                (int) ($config['max_limit'] ?? 100),
            );

            // Wire the static manager used by the Askable trait.
            AskManager::setInstance($ask);

            return $ask;
        });
    }

    public function boot(): void
    {
        // Resolve once so the Askable trait works even before first use.
        $this->app->make(Ask::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/ask.php' => $this->app->configPath('ask.php'),
            ], 'ask-config');
        }
    }

    /** @param array<string, mixed> $config */
    private function makeEngine(array $config): Engine
    {
        $claude = is_array($config['claude'] ?? null) ? $config['claude'] : [];
        $key = (string) ($claude['api_key'] ?? '');

        if (($config['engine'] ?? 'mock') === 'claude' && $key !== '') {
            return new ClaudeEngine($key, (string) ($claude['model'] ?? 'claude-sonnet-5-5'));
        }

        return new MockEngine();
    }

    /**
     * @param array<string, mixed> $config
     * @return list<string>
     */
    private function operators(array $config): array
    {
        $ops = $config['operators'] ?? PlanValidator::DEFAULT_OPERATORS;

        return is_array($ops) ? array_values(array_map('strval', $ops)) : PlanValidator::DEFAULT_OPERATORS;
    }
}
