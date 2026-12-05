<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Hours;
use Database\Seeders\MenuSeeder;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function index(): View
    {
        // Safety net: load the menu on first visit if `php artisan db:seed` was never run.
        if (Category::query()->doesntExist()) {
            app(MenuSeeder::class)->run();
        }

        $now = Hours::now();
        $categories = Category::with('items')->orderBy('position')->get();

        $availability = $categories->mapWithKeys(fn (Category $c) => [
            $c->id => Hours::categoryAvailable($c, $now),
        ]);

        return view('storefront', [
            'categories' => $categories,
            'availability' => $availability,
            'now' => $now,
            'isOpen' => Hours::isOpen($now),
            'todayHours' => Hours::todayLabel($now),
            'week' => Hours::week(),
        ]);
    }
}
