<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'creator_id', 'category_id', 'title', 'description',
        'date', 'time', 'street', 'house_number', 'postal_code', 'city', 'address_note',
        'latitude', 'longitude', 'max_participants', 'visibility',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'latitude' => 'float',
            'longitude' => 'float',
            'max_participants' => 'integer',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'event_participants')->withTimestamps();
    }

    public function requests()
    {
        return $this->hasMany(EventRequest::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function participantCount()
    {
        return $this->participants()->count();
    }

    public function isFull()
    {
        if (!$this->max_participants) return false;
        return $this->participantCount() >= $this->max_participants;
    }
}
