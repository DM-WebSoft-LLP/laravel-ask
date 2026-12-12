<?php

declare(strict_types=1);

namespace DMWebSoft\LaravelAsk\Tests\Fixtures;

use DMWebSoft\LaravelAsk\Askable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $country
 * @property string $status
 * @property int $total_spent
 * @property int $orders_count
 */
final class Customer extends Model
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
