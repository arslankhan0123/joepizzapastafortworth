<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    /**
     * Format of database/data/menu.txt:
     *   "# Category | note | flags"   (flags: favorites, lunch, weekdays; comma separated)
     *   "Item name | price | description"
     */
    public function run(): void
    {
        $lines = file(database_path('data/menu.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        MenuItem::query()->delete();
        Category::query()->delete();

        $category = null;
        $catPos = 0;
        $itemPos = 0;

        foreach ($lines as $line) {
            $parts = array_map('trim', explode('|', $line));

            if (str_starts_with($line, '# ')) {
                $flags = array_filter(array_map('trim', explode(',', $parts[2] ?? '')));
                $name = trim(substr($parts[0], 2));
                $category = Category::create([
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'note' => ($parts[1] ?? '') ?: null,
                    'is_featured' => in_array('favorites', $flags, true),
                    'lunch_only' => in_array('lunch', $flags, true),
                    'weekdays_only' => in_array('weekdays', $flags, true),
                    'position' => ++$catPos,
                ]);
                $itemPos = 0;

                continue;
            }

            MenuItem::create([
                'category_id' => $category->id,
                'name' => $parts[0],
                'price_cents' => (int) round(((float) $parts[1]) * 100),
                'description' => ($parts[2] ?? '') ?: null,
                'position' => ++$itemPos,
            ]);
        }
    }
}
