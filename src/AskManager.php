<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk;

use DMWebSoft\LaravelAsk\Engines\MockEngine;

/**
 * Holds the active {@see Ask} instance for the {@see Askable} trait. In Laravel
 * the service provider sets this from config; standalone (or in tests) it lazily
 * builds a safe default backed by the offline {@see MockEngine}.
 */
final class AskManager
{
    private static ?Ask $instance = null;

    public static function instance(): Ask
    {
        return self::$instance ??= self::default();
    }

    public static function setInstance(?Ask $ask): void
    {
        self::$instance = $ask;
    }

    public static function default(): Ask
    {
        return new Ask(new MockEngine(), new PlanValidator(), new QueryExecutor());
    }
}
