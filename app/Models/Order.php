<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = [];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function money(string $column): string
    {
        return Money::format((int) $this->{$column . '_cents'});
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
