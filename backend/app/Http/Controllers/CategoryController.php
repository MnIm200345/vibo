<?php

namespace App\Http\Controllers;

use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('name')->get();

        return response()->json([
            'categories' => $categories->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'icon_name' => $cat->icon_name,
                    'color_bg' => $cat->color_bg,
                    'color_text' => $cat->color_text,
                ];
            }),
        ]);
    }
}
