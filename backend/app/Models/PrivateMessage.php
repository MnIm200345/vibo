<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrivateMessage extends Model
{
    protected $fillable = ['private_conversation_id', 'user_id', 'body', 'type'];

    public function conversation()
    {
        return $this->belongsTo(PrivateConversation::class, 'private_conversation_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
