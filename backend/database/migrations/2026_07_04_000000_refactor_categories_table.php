<?php

use App\Models\Category;
use App\Models\Event;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create the new categories or update if exists
        $newCategories = [
            ['name' => 'Gaming',            'icon_name' => 'gaming',   'color_bg' => '#e8f4ff', 'color_text' => '#4a7fd4'],
            ['name' => 'Sport',             'icon_name' => 'sport',    'color_bg' => '#ffe8e8', 'color_text' => '#d44a4a'],
            ['name' => 'Musik',             'icon_name' => 'music',    'color_bg' => '#fdf6e3', 'color_text' => '#c8922a'],
            ['name' => 'Essen / Food',      'icon_name' => 'cooking',  'color_bg' => '#f6ead6', 'color_text' => '#c98a3c'],
            ['name' => 'Lernen / Workshop', 'icon_name' => 'reading',  'color_bg' => '#eeeeff', 'color_text' => '#4a7fd4'],
            ['name' => 'Treffen / Freizeit', 'icon_name' => 'users',    'color_bg' => '#eaf3e6', 'color_text' => '#5c8a4e'],
            ['name' => 'Sonstiges',         'icon_name' => 'calendar', 'color_bg' => '#f5f6f1', 'color_text' => '#7b857a'],
        ];

        $categoryMap = [];
        foreach ($newCategories as $cat) {
            $created = Category::updateOrCreate(['name' => $cat['name']], $cat);
            $categoryMap[$cat['name']] = $created->id;
        }

        // 2. Fetch all events and migrate their category_id
        $events = Event::all();
        foreach ($events as $event) {
            $newId = null;
            if ($event->category_id) {
                // Get the old category name
                $oldCategory = DB::table('categories')->where('id', $event->category_id)->first();
                if ($oldCategory) {
                    $name = $oldCategory->name;
                    if ($name === 'Sport' || $name === 'Fußball' || $name === 'Radfahren' || $name === 'Klettern') {
                        $newId = $categoryMap['Sport'] ?? null;
                    } elseif ($name === 'Musik' || $name === 'Tanzen') {
                        $newId = $categoryMap['Musik'] ?? null;
                    } elseif ($name === 'Gaming') {
                        $newId = $categoryMap['Gaming'] ?? null;
                    } elseif ($name === 'Kochen') {
                        $newId = $categoryMap['Essen / Food'] ?? null;
                    } elseif ($name === 'Lesen' || $name === 'Fotografie') {
                        $newId = $categoryMap['Lernen / Workshop'] ?? null;
                    } elseif ($name === 'Yoga' || $name === 'Natur') {
                        $newId = $categoryMap['Treffen / Freizeit'] ?? null;
                    }
                }
            }
            
            if (!$newId) {
                $newId = $categoryMap['Sonstiges'] ?? null;
            }

            if ($newId) {
                DB::table('events')->where('id', $event->id)->update(['category_id' => $newId]);
            }
        }

        // 3. Delete any category that is not in the list of new categories
        $newNames = array_column($newCategories, 'name');
        Category::whereNotIn('name', $newNames)->delete();
    }

    public function down(): void
    {
        //
    }
};
