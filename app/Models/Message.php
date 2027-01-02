<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
protected $fillable = ['sender_id', 'receiver_id', 'ticket_id', 'body', 'is_read'];

public function ticket() {
    return $this->belongsTo(Ticket::class);
}
    /** Replies outlive the account that wrote them, so chats show a stand-in name for the sender. */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')
            ->withDefault(['name' => 'Deleted user', 'surname' => '']);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}