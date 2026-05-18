<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatRoom;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    protected ChatService $chatService;

    public function __construct(ChatService $chatService)
    {
        $this->chatService = $chatService;
    }

    /**
     * Get all chat rooms for authenticated user
     */
    public function index(Request $request): JsonResponse
    {
        $limit = $request->get('limit', 50);
        $rooms = $this->chatService->getUserRooms(Auth::id(), $limit);

        return response()->json([
            'success' => true,
            'data' => $rooms,
        ]);
    }

    /**
     * Create a private chat with another user
     */
    public function createPrivateChat(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $targetUser = User::find($request->user_id);
        $currentUser = Auth::user();

        if ($targetUser->id === $currentUser->id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot create chat with yourself',
            ], 422);
        }

        $room = $this->chatService->createPrivateChat($currentUser, $targetUser);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $room->id,
                'type' => $room->type,
                'name' => $targetUser->name,
                'created_at' => $room->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Create a group chat
     */
    public function createGroupChat(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'participant_ids' => 'required|array|min:1',
            'participant_ids.*' => 'integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $room = $this->chatService->createGroupChat(
            $request->name,
            Auth::user(),
            $request->participant_ids
        );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $room->id,
                'name' => $room->name,
                'type' => $room->type,
                'created_at' => $room->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Get messages in a chat room
     */
    public function getMessages(int $roomId, Request $request): JsonResponse
    {
        // Verify user is participant
        $isParticipant = ChatRoom::join('chat_room_participants', 'chat_rooms.id', '=', 'chat_room_participants.chat_room_id')
            ->where('chat_rooms.id', $roomId)
            ->where('chat_room_participants.user_id', Auth::id())
            ->where('chat_room_participants.is_active', true)
            ->exists();

        if (!$isParticipant) {
            return response()->json([
                'success' => false,
                'message' => 'You are not a participant of this chat',
            ], 403);
        }

        $limit = min($request->get('limit', 50), 100);
        $beforeId = $request->get('before_id');

        $messages = $this->chatService->getMessages($roomId, $limit, $beforeId);

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    /**
     * Send a message
     */
    public function sendMessage(int $roomId, Request $request): JsonResponse
    {
        // Verify user is participant
        $isParticipant = ChatRoom::join('chat_room_participants', 'chat_rooms.id', '=', 'chat_room_participants.chat_room_id')
            ->where('chat_rooms.id', $roomId)
            ->where('chat_room_participants.user_id', Auth::id())
            ->where('chat_room_participants.is_active', true)
            ->exists();

        if (!$isParticipant) {
            return response()->json([
                'success' => false,
                'message' => 'You are not a participant of this chat',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'message' => 'required_if:message_type,text|string|max:5000',
            'message_type' => 'in:text,image,file',
            'attachment_url' => 'required_if:message_type,image,file|url',
            'attachment_name' => 'required_if:message_type,image,file|string|max:255',
            'attachment_mime' => 'required_if:message_type,image,file|string|max:100',
            'attachment_size' => 'required_if:message_type,image,file|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        if ($request->message_type === 'text') {
            $chatMessage = $this->chatService->sendMessage(
                $roomId,
                Auth::id(),
                $request->message
            );
        } else {
            $chatMessage = $this->chatService->sendFileMessage(
                $roomId,
                Auth::id(),
                $request->attachment_url,
                $request->attachment_name,
                $request->attachment_mime,
                $request->attachment_size
            );
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $chatMessage->id,
                'message' => $chatMessage->message,
                'message_type' => $chatMessage->message_type,
                'created_at' => $chatMessage->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Mark a message as read
     */
    public function markAsRead(int $messageId): JsonResponse
    {
        $message = ChatMessage::find($messageId);

        if (!$message) {
            return response()->json([
                'success' => false,
                'message' => 'Message not found',
            ], 404);
        }

        // Verify user is participant
        $isParticipant = ChatRoom::join('chat_room_participants', 'chat_rooms.id', '=', 'chat_room_participants.chat_room_id')
            ->where('chat_rooms.id', $message->chat_room_id)
            ->where('chat_room_participants.user_id', Auth::id())
            ->where('chat_room_participants.is_active', true)
            ->exists();

        if (!$isParticipant) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $this->chatService->markMessageAsRead($messageId, Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Message marked as read',
        ]);
    }

    /**
     * Mark all messages in a room as read
     */
    public function markAllAsRead(int $roomId): JsonResponse
    {
        $this->chatService->markAllMessagesAsRead($roomId, Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'All messages marked as read',
        ]);
    }

    /**
     * Update typing status
     */
    public function updateTypingStatus(int $roomId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'is_typing' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $this->chatService->updateTypingStatus($roomId, Auth::id(), $request->is_typing);

        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Get typing users in a room
     */
    public function getTypingUsers(int $roomId): JsonResponse
    {
        $typingUsers = $this->chatService->getTypingUsers($roomId);

        return response()->json([
            'success' => true,
            'data' => $typingUsers,
        ]);
    }

    /**
     * Edit a message
     */
    public function editMessage(int $messageId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:5000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $message = $this->chatService->editMessage($messageId, Auth::id(), $request->message);

        if (!$message) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot edit this message',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $message->id,
                'message' => $message->message,
                'is_edited' => $message->is_edited,
                'edited_at' => $message->edited_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Delete a message
     */
    public function deleteMessage(int $messageId): JsonResponse
    {
        $deleted = $this->chatService->deleteMessage($messageId, Auth::id());

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete this message',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Message deleted',
        ]);
    }

    /**
     * Upload file for chat attachment
     */
    public function uploadFile(int $roomId, Request $request): JsonResponse
    {
        // Verify user is participant
        $isParticipant = ChatRoom::join('chat_room_participants', 'chat_rooms.id', '=', 'chat_room_participants.chat_room_id')
            ->where('chat_rooms.id', $roomId)
            ->where('chat_room_participants.user_id', Auth::id())
            ->where('chat_room_participants.is_active', true)
            ->exists();

        if (!$isParticipant) {
            return response()->json([
                'success' => false,
                'message' => 'You are not a participant of this chat',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:10240', // Max 10MB
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $file = $request->file('file');
        $path = $file->store('chat/' . $roomId, 'public');

        return response()->json([
            'success' => true,
            'data' => [
                'url' => asset('storage/' . $path),
                'name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ],
        ]);
    }
}
