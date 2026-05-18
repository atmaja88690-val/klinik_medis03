<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatRoom extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'created_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ChatRoomParticipant::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    /**
     * Get the latest message in this room
     */
    public function latestMessage(): ?ChatMessage
    {
        return $this->messages()->latest()->first();
    }

    /**
     * Get unread message count for a user
     */
    public function getUnreadCountForUser(int $userId): int
    {
        $participant = $this->participants()
            ->where('user_id', $userId)
            ->first();

        if (!$participant) {
            return 0;
        }

        return $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where(function ($query) use ($participant) {
                $query->whereNull('read_at')
                    ->orWhere('created_at', '>', $participant->last_read_at);
            })
            ->count();
    }

    /**
     * Check if this is a private chat between two users
     */
    public function isPrivateChat(): bool
    {
        return $this->type === 'private';
    }

    /**
     * Get the other participant in a private chat
     */
    public function getOtherParticipant(int $userId): ?ChatRoomParticipant
    {
        if (!$this->isPrivateChat()) {
            return null;
        }

        return $this->participants()
            ->where('user_id', '!=', $userId)
            ->where('is_active', true)
            ->first();
    }
}
