<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatMessage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'chat_room_id',
        'sender_id',
        'message',
        'message_type',
        'attachment_url',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'is_edited',
        'edited_at',
        'read_at',
        'delivered_at',
    ];

    protected $casts = [
        'is_edited' => 'boolean',
        'edited_at' => 'datetime',
        'read_at' => 'datetime',
        'delivered_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function chatRoom(): BelongsTo
    {
        return $this->belongsTo(ChatRoom::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(ChatMessageRead::class);
    }

    /**
     * Mark this message as delivered
     */
    public function markAsDelivered(): void
    {
        if (!$this->delivered_at) {
            $this->update(['delivered_at' => now()]);
        }
    }

    /**
     * Mark this message as read
     */
    public function markAsRead(): void
    {
        if (!$this->read_at) {
            $this->update(['read_at' => now()]);
        }
    }

    /**
     * Check if message has been read by a specific user
     */
    public function isReadBy(int $userId): bool
    {
        return $this->reads()
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Get read count for this message
     */
    public function getReadCount(): int
    {
        return $this->reads()->count();
    }

    /**
     * Scope to get only unread messages for a user
     */
    public function scopeUnreadFor($query, int $userId)
    {
        return $query->where('sender_id', '!=', $userId)
            ->where(function ($q) use ($userId) {
                $q->whereDoesntHave('reads', function ($q2) use ($userId) {
                    $q2->where('user_id', $userId);
                })
                ->orWhereHas('reads', function ($q2) use ($userId) {
                    $q2->where('user_id', $userId)
                        ->whereColumn('read_at', '<', 'chat_messages.created_at');
                });
            });
    }
}
