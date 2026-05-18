<?php

namespace App\Services;

use App\Models\ChatRoom;
use App\Models\ChatRoomParticipant;
use App\Models\ChatMessage;
use App\Models\ChatMessageRead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;

class ChatService
{
    /**
     * Create a private chat room between two users
     */
    public function createPrivateChat(User $user1, User $user2): ChatRoom
    {
        // Check if room already exists
        $existingRoom = DB::table('chat_rooms')
            ->join('chat_room_participants as p1', 'chat_rooms.id', '=', 'p1.chat_room_id')
            ->join('chat_room_participants as p2', 'chat_rooms.id', '=', 'p2.chat_room_id')
            ->where('chat_rooms.type', 'private')
            ->where('p1.user_id', $user1->id)
            ->where('p2.user_id', $user2->id)
            ->select('chat_rooms.*')
            ->first();

        if ($existingRoom) {
            return ChatRoom::find($existingRoom->id);
        }

        return DB::transaction(function () use ($user1, $user2) {
            $room = ChatRoom::create([
                'type' => 'private',
                'created_by' => $user1->id,
            ]);

            ChatRoomParticipant::create([
                'chat_room_id' => $room->id,
                'user_id' => $user1->id,
                'is_admin' => true,
            ]);

            ChatRoomParticipant::create([
                'chat_room_id' => $room->id,
                'user_id' => $user2->id,
                'is_admin' => false,
            ]);

            return $room;
        });
    }

    /**
     * Create a group chat room
     */
    public function createGroupChat(string $name, User $creator, array $participantIds): ChatRoom
    {
        return DB::transaction(function () use ($name, $creator, $participantIds) {
            $room = ChatRoom::create([
                'name' => $name,
                'type' => 'group',
                'created_by' => $creator->id,
            ]);

            // Add creator as admin
            ChatRoomParticipant::create([
                'chat_room_id' => $room->id,
                'user_id' => $creator->id,
                'is_admin' => true,
            ]);

            // Add other participants
            foreach ($participantIds as $userId) {
                if ($userId != $creator->id) {
                    ChatRoomParticipant::create([
                        'chat_room_id' => $room->id,
                        'user_id' => $userId,
                        'is_admin' => false,
                    ]);
                }
            }

            return $room;
        });
    }

    /**
     * Send a text message
     */
    public function sendMessage(int $roomId, int $senderId, string $message, string $type = 'text'): ChatMessage
    {
        $chatMessage = ChatMessage::create([
            'chat_room_id' => $roomId,
            'sender_id' => $senderId,
            'message' => $message,
            'message_type' => $type,
        ]);

        // Update participant's last_read_at for sender
        ChatRoomParticipant::where('chat_room_id', $roomId)
            ->where('user_id', $senderId)
            ->update(['last_read_at' => now()]);

        // Broadcast via Redis for real-time
        $this->broadcastMessage($chatMessage);

        // Clear typing status
        $this->clearTypingStatus($roomId, $senderId);

        return $chatMessage;
    }

    /**
     * Send a file/image message
     */
    public function sendFileMessage(
        int $roomId,
        int $senderId,
        string $fileUrl,
        string $fileName,
        string $mimeType,
        int $fileSize
    ): ChatMessage {
        $messageType = str_starts_with($mimeType, 'image/') ? 'image' : 'file';

        $chatMessage = ChatMessage::create([
            'chat_room_id' => $roomId,
            'sender_id' => $senderId,
            'message' => $fileName,
            'message_type' => $messageType,
            'attachment_url' => $fileUrl,
            'attachment_name' => $fileName,
            'attachment_mime' => $mimeType,
            'attachment_size' => $fileSize,
        ]);

        $this->broadcastMessage($chatMessage);
        $this->clearTypingStatus($roomId, $senderId);

        return $chatMessage;
    }

    /**
     * Get messages for a room with pagination
     */
    public function getMessages(int $roomId, int $limit = 50, int $beforeId = null): array
    {
        $query = ChatMessage::with(['sender:id,name,email', 'reads.user_id'])
            ->where('chat_room_id', $roomId)
            ->orderBy('created_at', 'desc');

        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        $messages = $query->limit($limit)->get()->reverse()->values();

        return $messages->map(function ($message) {
            return [
                'id' => $message->id,
                'chat_room_id' => $message->chat_room_id,
                'sender' => [
                    'id' => $message->sender->id,
                    'name' => $message->sender->name,
                    'email' => $message->sender->email,
                ],
                'message' => $message->message,
                'message_type' => $message->message_type,
                'attachment_url' => $message->attachment_url,
                'attachment_name' => $message->attachment_name,
                'attachment_mime' => $message->attachment_mime,
                'attachment_size' => $message->attachment_size,
                'is_edited' => $message->is_edited,
                'edited_at' => $message->edited_at?->toIso8601String(),
                'read_at' => $message->read_at?->toIso8601String(),
                'delivered_at' => $message->delivered_at?->toIso8601String(),
                'created_at' => $message->created_at->toIso8601String(),
                'read_by' => $message->reads->pluck('user_id')->toArray(),
            ];
        })->toArray();
    }

    /**
     * Mark message as read
     */
    public function markMessageAsRead(int $messageId, int $userId): void
    {
        $message = ChatMessage::find($messageId);
        
        if (!$message) {
            return;
        }

        // Create read record if not exists
        ChatMessageRead::firstOrCreate(
            ['chat_message_id' => $messageId, 'user_id' => $userId],
            ['read_at' => now()]
        );

        // Update message read_at if this is the latest unread message
        $message->markAsRead();

        // Update participant's last_read_at
        ChatRoomParticipant::where('chat_room_id', $message->chat_room_id)
            ->where('user_id', $userId)
            ->update(['last_read_at' => now()]);

        // Broadcast read status via Redis
        $this->broadcastReadStatus($message->chat_room_id, $messageId, $userId);
    }

    /**
     * Mark all messages in a room as read for a user
     */
    public function markAllMessagesAsRead(int $roomId, int $userId): void
    {
        $participant = ChatRoomParticipant::where('chat_room_id', $roomId)
            ->where('user_id', $userId)
            ->first();

        if (!$participant) {
            return;
        }

        $participant->markAllAsRead();
    }

    /**
     * Get chat rooms for a user
     */
    public function getUserRooms(int $userId, int $limit = 50): array
    {
        $rooms = ChatRoom::with([
            'participants.user:id,name,email',
            'creator:id,name,email',
            'latestMessage.sender:id,name',
        ])
        ->join('chat_room_participants', 'chat_rooms.id', '=', 'chat_room_participants.chat_room_id')
        ->where('chat_room_participants.user_id', $userId)
        ->where('chat_room_participants.is_active', true)
        ->orderBy('chat_rooms.updated_at', 'desc')
        ->limit($limit)
        ->get();

        return $rooms->map(function ($room) use ($userId) {
            $otherParticipant = $room->isPrivateChat() 
                ? $room->getOtherParticipant($userId)
                : null;

            return [
                'id' => $room->id,
                'name' => $room->name ?? ($otherParticipant?->user->name ?? 'Unknown'),
                'type' => $room->type,
                'avatar' => $otherParticipant?->user->email ?? null,
                'created_by' => [
                    'id' => $room->creator->id,
                    'name' => $room->creator->name,
                ],
                'participants_count' => $room->participants->count(),
                'unread_count' => $room->getUnreadCountForUser($userId),
                'latest_message' => $room->latestMessage ? [
                    'id' => $room->latestMessage->id,
                    'message' => $room->latestMessage->message,
                    'message_type' => $room->latestMessage->message_type,
                    'sender_name' => $room->latestMessage->sender->name,
                    'created_at' => $room->latestMessage->created_at->toIso8601String(),
                ] : null,
                'updated_at' => $room->updated_at->toIso8601String(),
            ];
        })->toArray();
    }

    /**
     * Update typing status using Redis
     */
    public function updateTypingStatus(int $roomId, int $userId, bool $isTyping): void
    {
        if (!extension_loaded('redis')) {
            return;
        }

        try {
            $key = "chat:typing:{$roomId}";
            
            if ($isTyping) {
                Redis::hset($key, $userId, now()->toIso8601String());
                Redis::expire($key, 30); // Expire after 30 seconds
            } else {
                Redis::hdel($key, $userId);
            }

            // Broadcast typing status
            $this->broadcastTypingStatus($roomId, $userId, $isTyping);
        } catch (\Exception $e) {
            // Log error but don't fail the request
            \Log::error('Redis typing status error: ' . $e->getMessage());
        }
    }

    /**
     * Get users currently typing in a room
     */
    public function getTypingUsers(int $roomId): array
    {
        if (!extension_loaded('redis')) {
            return [];
        }

        try {
            $key = "chat:typing:{$roomId}";
            $typingData = Redis::hgetall($key);
            
            if (!is_array($typingData)) {
                return [];
            }

            $userIds = array_keys($typingData);
            
            return User::whereIn('id', $userIds)
                ->select('id', 'name', 'email')
                ->get()
                ->map(fn($user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ])
                ->toArray();
        } catch (\Exception $e) {
            \Log::error('Redis get typing users error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Clear typing status from database
     */
    public function clearTypingStatus(int $roomId, int $userId): void
    {
        DB::table('chat_typing_status')
            ->where('chat_room_id', $roomId)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Broadcast message via Redis channel
     */
    protected function broadcastMessage(ChatMessage $message): void
    {
        if (!extension_loaded('redis')) {
            return;
        }

        try {
            $data = [
                'event' => 'new_message',
                'chat_room_id' => $message->chat_room_id,
                'message' => [
                    'id' => $message->id,
                    'sender_id' => $message->sender_id,
                    'message' => $message->message,
                    'message_type' => $message->message_type,
                    'attachment_url' => $message->attachment_url,
                    'created_at' => $message->created_at->toIso8601String(),
                ],
            ];

            Redis::publish("chat:{$message->chat_room_id}", json_encode($data));
        } catch (\Exception $e) {
            \Log::error('Redis broadcast message error: ' . $e->getMessage());
        }
    }

    /**
     * Broadcast read status via Redis
     */
    protected function broadcastReadStatus(int $roomId, int $messageId, int $userId): void
    {
        if (!extension_loaded('redis')) {
            return;
        }

        try {
            $data = [
                'event' => 'message_read',
                'chat_room_id' => $roomId,
                'message_id' => $messageId,
                'user_id' => $userId,
                'read_at' => now()->toIso8601String(),
            ];

            Redis::publish("chat:{$roomId}", json_encode($data));
        } catch (\Exception $e) {
            \Log::error('Redis broadcast read status error: ' . $e->getMessage());
        }
    }

    /**
     * Broadcast typing status via Redis
     */
    protected function broadcastTypingStatus(int $roomId, int $userId, bool $isTyping): void
    {
        if (!extension_loaded('redis')) {
            return;
        }

        try {
            $user = User::find($userId);
            $data = [
                'event' => 'typing_status',
                'chat_room_id' => $roomId,
                'user_id' => $userId,
                'user_name' => $user?->name ?? 'Unknown',
                'is_typing' => $isTyping,
            ];

            Redis::publish("chat:{$roomId}", json_encode($data));
        } catch (\Exception $e) {
            \Log::error('Redis broadcast typing status error: ' . $e->getMessage());
        }
    }

    /**
     * Delete a message (soft delete)
     */
    public function deleteMessage(int $messageId, int $userId): bool
    {
        $message = ChatMessage::where('id', $messageId)
            ->where('sender_id', $userId)
            ->first();

        if (!$message) {
            return false;
        }

        $message->delete();

        // Broadcast deletion
        if (extension_loaded('redis')) {
            try {
                $data = [
                    'event' => 'message_deleted',
                    'chat_room_id' => $message->chat_room_id,
                    'message_id' => $messageId,
                ];
                Redis::publish("chat:{$message->chat_room_id}", json_encode($data));
            } catch (\Exception $e) {
                \Log::error('Redis broadcast delete error: ' . $e->getMessage());
            }
        }

        return true;
    }

    /**
     * Edit a message
     */
    public function editMessage(int $messageId, int $userId, string $newMessage): ?ChatMessage
    {
        $message = ChatMessage::where('id', $messageId)
            ->where('sender_id', $userId)
            ->where('message_type', 'text')
            ->first();

        if (!$message) {
            return null;
        }

        $message->update([
            'message' => $newMessage,
            'is_edited' => true,
            'edited_at' => now(),
        ]);

        // Broadcast edit
        if (extension_loaded('redis')) {
            try {
                $data = [
                    'event' => 'message_edited',
                    'chat_room_id' => $message->chat_room_id,
                    'message' => [
                        'id' => $message->id,
                        'message' => $newMessage,
                        'is_edited' => true,
                        'edited_at' => $message->edited_at->toIso8601String(),
                    ],
                ];
                Redis::publish("chat:{$message->chat_room_id}", json_encode($data));
            } catch (\Exception $e) {
                \Log::error('Redis broadcast edit error: ' . $e->getMessage());
            }
        }

        return $message;
    }
}
