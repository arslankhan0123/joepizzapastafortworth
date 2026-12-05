<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'note', 'is_featured', 'lunch_only', 'weekdays_only', 'position'];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'lunch_only' => 'boolean',
            'weekdays_only' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->where('is_active', true)->orderBy('position');
    }
}
