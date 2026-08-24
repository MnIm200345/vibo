<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = ['user_id', 'bio', 'avatar_url', 'interests'];

    protected function casts(): array
    {
        return [
            'interests' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
