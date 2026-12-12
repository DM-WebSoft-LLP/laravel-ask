<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Tests;

use DMWebSoft\LaravelAsk\AskManager;
use DMWebSoft\LaravelAsk\Tests\Fixtures\Customer;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private static bool $booted = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$booted) {
            $capsule = new Capsule();
            $capsule->addConnection([
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ]);
            $capsule->setAsGlobal();
            $capsule->bootEloquent();
            self::$booted = true;
        }

        AskManager::setInstance(null); // reset to the default (mock) engine

        Capsule::schema()->dropIfExists('customers');
        Capsule::schema()->create('customers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('country');
            $table->string('status');
            $table->integer('total_spent');
            $table->integer('orders_count');
        });

        $this->seed();
    }

    private function seed(): void
    {
        $rows = [
            ['name' => 'Aarav', 'country' => 'India', 'status' => 'active', 'total_spent' => 95000, 'orders_count' => 42],
            ['name' => 'Bianca', 'country' => 'USA', 'status' => 'active', 'total_spent' => 120000, 'orders_count' => 30],
            ['name' => 'Chen', 'country' => 'China', 'status' => 'churned', 'total_spent' => 15000, 'orders_count' => 5],
            ['name' => 'Diya', 'country' => 'India', 'status' => 'active', 'total_spent' => 78000, 'orders_count' => 18],
            ['name' => 'Emil', 'country' => 'Germany', 'status' => 'churned', 'total_spent' => 5000, 'orders_count' => 2],
            ['name' => 'Farah', 'country' => 'UAE', 'status' => 'active', 'total_spent' => 64000, 'orders_count' => 25],
            ['name' => 'Gita', 'country' => 'India', 'status' => 'active', 'total_spent' => 110000, 'orders_count' => 51],
            ['name' => 'Hans', 'country' => 'Germany', 'status' => 'active', 'total_spent' => 42000, 'orders_count' => 12],
        ];

        foreach ($rows as $row) {
            Customer::query()->create($row);
        }
    }
}
