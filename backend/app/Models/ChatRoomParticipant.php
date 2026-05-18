<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatRoomParticipant extends Model
{
    protected $fillable = [
        'chat_room_id',
        'user_id',
        'last_read_at',
        'is_admin',
        'is_active',
    ];

    protected $casts = [
        'last_read_at' => 'datetime',
        'is_admin' => 'boolean',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function chatRoom(): BelongsTo
    {
        return $this->belongsTo(ChatRoom::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mark all messages in this room as read for this user
     */
    public function markAllAsRead(): void
    {
        $this->chatRoom->messages()
            ->where('sender_id', '!=', $this->user_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->update(['last_read_at' => now()]);
    }

    /**
     * Get unread message count for this participant
     */
    public function getUnreadCount(): int
    {
        return $this->chatRoom->messages()
            ->where('sender_id', '!=', $this->user_id)
            ->where(function ($query) {
                $query->whereNull('read_at')
                    ->orWhere('created_at', '>', $this->last_read_at);
            })
            ->count();
    }
}
