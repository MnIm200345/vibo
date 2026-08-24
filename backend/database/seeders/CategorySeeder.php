<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Gaming',            'icon_name' => 'gaming',   'color_bg' => '#e8f4ff', 'color_text' => '#4a7fd4'],
            ['name' => 'Sport',             'icon_name' => 'sport',    'color_bg' => '#ffe8e8', 'color_text' => '#d44a4a'],
            ['name' => 'Musik',             'icon_name' => 'music',    'color_bg' => '#fdf6e3', 'color_text' => '#c8922a'],
            ['name' => 'Essen / Food',      'icon_name' => 'cooking',  'color_bg' => '#f6ead6', 'color_text' => '#c98a3c'],
            ['name' => 'Lernen / Workshop', 'icon_name' => 'reading',  'color_bg' => '#eeeeff', 'color_text' => '#4a7fd4'],
            ['name' => 'Treffen / Freizeit', 'icon_name' => 'users',    'color_bg' => '#eaf3e6', 'color_text' => '#5c8a4e'],
            ['name' => 'Sonstiges',         'icon_name' => 'calendar', 'color_bg' => '#f5f6f1', 'color_text' => '#7b857a'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['name' => $cat['name']], $cat);
        }
    }
}
