<?php

declare(strict_types=1);

/**
 * Zero-setup demo: boots an in-memory SQLite database, seeds a few customers,
 * and asks questions in plain English. No Laravel app, no API key.
 *
 *   composer install && php demo.php
 */

require __DIR__ . '/vendor/autoload.php';

use DMWebSoft\LaravelAsk\Askable;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;

$capsule = new Capsule();
$capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
$capsule->setAsGlobal();
$capsule->bootEloquent();

Capsule::schema()->create('customers', function (Blueprint $table): void {
    $table->increments('id');
    $table->string('name');
    $table->string('country');
    $table->string('status');
    $table->integer('total_spent');
    $table->integer('orders_count');
});

/**
 * @property string $name
 * @property string $country
 * @property string $status
 * @property int $total_spent
 * @property int $orders_count
 */
class Customer extends Model
{
    use Askable;

    protected $guarded = [];

    public $timestamps = false;

    /** @return list<string> */
    public function askableColumns(): array
    {
        return ['id', 'name', 'country', 'status', 'total_spent', 'orders_count'];
    }
}

$seed = [
    ['name' => 'Aarav', 'country' => 'India', 'status' => 'active', 'total_spent' => 95000, 'orders_count' => 42],
    ['name' => 'Bianca', 'country' => 'USA', 'status' => 'active', 'total_spent' => 120000, 'orders_count' => 30],
    ['name' => 'Chen', 'country' => 'China', 'status' => 'churned', 'total_spent' => 15000, 'orders_count' => 5],
    ['name' => 'Diya', 'country' => 'India', 'status' => 'active', 'total_spent' => 78000, 'orders_count' => 18],
    ['name' => 'Emil', 'country' => 'Germany', 'status' => 'churned', 'total_spent' => 5000, 'orders_count' => 2],
    ['name' => 'Farah', 'country' => 'UAE', 'status' => 'active', 'total_spent' => 64000, 'orders_count' => 25],
    ['name' => 'Gita', 'country' => 'India', 'status' => 'active', 'total_spent' => 110000, 'orders_count' => 51],
    ['name' => 'Hans', 'country' => 'Germany', 'status' => 'active', 'total_spent' => 42000, 'orders_count' => 12],
];
foreach ($seed as $row) {
    Customer::query()->create($row);
}

$questions = [
    'top 3 customers by total_spent',
    'active customers in India',
    'customers with more than 20 orders',
    'churned customers',
];

echo "laravel-ask — plain-English queries over Eloquent (mock engine, offline)\n";
echo str_repeat('=', 72) . "\n";

foreach ($questions as $question) {
    echo "\n❓ {$question}\n";
    $plan = Customer::askPlan($question);
    echo '   plan: ' . json_encode($plan->toArray()) . "\n";
    foreach (Customer::ask($question) as $c) {
        echo "   • {$c->name} — {$c->country}, {$c->status}, spent {$c->total_spent}, {$c->orders_count} orders\n";
    }
}

echo "\n" . str_repeat('-', 72) . "\n";
echo "Mock engine is offline & deterministic. For real natural language, set\n";
echo "ASK_ENGINE=claude and ANTHROPIC_API_KEY. Every plan is still validated\n";
echo "against the model's allow-list before any query runs.\n";
