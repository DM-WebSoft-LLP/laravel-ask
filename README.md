# laravel-ask

[![CI](https://github.com/DM-WebSoft-LLP/laravel-ask/actions/workflows/ci.yml/badge.svg)](https://github.com/DM-WebSoft-LLP/laravel-ask/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.2--8.4-777BB4?style=flat&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-10--12-FF2D20?style=flat&logo=laravel&logoColor=white)
![PHPStan](https://img.shields.io/badge/PHPStan-level%206-2a2a2a?style=flat)
![License: MIT](https://img.shields.io/badge/license-MIT-green?style=flat)
![PRs welcome](https://img.shields.io/badge/PRs-welcome-brightgreen?style=flat)

> An AI Pod by **DMAI** — the AI studio at DM WebSoft LLP.

**Ask your Eloquent models questions in plain English — safely.**

```php
Customer::ask('top 3 customers by total_spent');
Customer::ask('active customers in India');
Order::ask('unpaid orders over ₹50,000');
```

The twist most "AI SQL" tools get wrong: **laravel-ask never lets a model write SQL.** A question becomes a **structured query plan**, every field of that plan is checked against a per-model **allow-list**, and only then is it turned into a **read-only Eloquent query**. So it's **injection-safe by design** — an adversarial question can't reach a column you didn't permit, can't mutate data, and can't exceed your row cap.

## How it works

```
question ─▶ Engine ─▶ QueryPlan ─▶ PlanValidator ─▶ QueryExecutor ─▶ results
            (mock/      (filters,    (allow-list:     (read-only
             claude)     order,       columns +        Eloquent:
                         limit)       operators +      where/orderBy/
                                      row cap)         limit/get)
```

The engine only *proposes*; the validator *disposes*. Nothing the engine returns is trusted until it passes the allow-list.

## Install

Until it's on Packagist, install straight from GitHub — add the repository and require it:

```jsonc
// composer.json
"repositories": [
  { "type": "vcs", "url": "https://github.com/DM-WebSoft-LLP/laravel-ask" }
]
```

```bash
composer require dmwebsoft/laravel-ask:dev-main
```

Laravel auto-discovers the service provider. Publish the config if you like:

```bash
php artisan vendor:publish --tag=ask-config
```

## Use it

Add the trait, and declare which columns a question may touch:

```php
use DMWebSoft\LaravelAsk\Askable;

class Customer extends Model
{
    use Askable;

    public function askableColumns(): array
    {
        return ['name', 'country', 'status', 'total_spent', 'orders_count'];
    }
}
```

```php
Customer::ask('top 5 customers by total_spent');     // Collection of models
Customer::askPlan('churned customers in Germany');   // preview the plan, run nothing
```

> No `askableColumns()`? It falls back to the model's `$fillable` plus key and timestamps. Declaring the list explicitly is recommended — it's your allow-list.

## Mock vs Claude engine

| Engine | When | Needs a key |
|---|---|---|
| **mock** (default) | offline, deterministic heuristics — great for dev, demos and CI | no |
| **claude** | real natural-language understanding via Anthropic | yes |

```dotenv
ASK_ENGINE=claude
ANTHROPIC_API_KEY=sk-ant-...
```

Both engines feed the **same validator** — switching to Claude never widens what a question can do.

## Safety guarantees

- ✅ **Read-only** — only `SELECT` (where / orderBy / limit / get). Never update, delete or insert.
- ✅ **Allow-listed columns** — a question can only reference columns you declare.
- ✅ **Allow-listed operators** — `= != > < >= <= like in` only.
- ✅ **Row cap** — results are hard-limited (`max_limit`, default 100).
- ✅ **No raw SQL** — values are bound as query parameters; nothing is string-interpolated.

## Try it now (zero setup)

```bash
git clone https://github.com/DM-WebSoft-LLP/laravel-ask.git
cd laravel-ask && composer install
php demo.php      # boots in-memory SQLite, asks four questions
```

## Quality

```bash
composer test       # PHPUnit
composer analyse    # PHPStan level 6
```

CI runs both on PHP 8.2, 8.3 and 8.4.

## Honest limits

The mock engine is a lightweight heuristic — it handles `top N`, `by <column>`, numeric comparisons, status words and `in <Place>`, not arbitrary phrasing. For real language, use the Claude engine. Either way, this is a **safe query helper**, not a replacement for a considered API on sensitive data — keep it behind your own auth and policies.

## Built by DM WebSoft

**DM WebSoft** builds AI-native Laravel & PHP applications — safely, for production. 10+ years, 500+ projects.

📧 **bhargav@dmwebsoft.com** · 💬 **WhatsApp [+91 97128 00450](https://wa.me/919712800450)** · 🌐 [dmwebsoft.com](https://www.dmwebsoft.com)

Pairs with our [WordPress MCP server](https://github.com/DM-WebSoft-LLP/wordpress-mcp) and [WordPress Dev Skill](https://github.com/DM-WebSoft-LLP/wordpress-skill).

## License

MIT © DM WebSoft LLP.
