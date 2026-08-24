<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'icon_name', 'color_bg', 'color_text'];

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}
