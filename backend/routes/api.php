<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChatController;

/*
|--------------------------------------------------------------------------
| API Routes - Chat Feature
|--------------------------------------------------------------------------
*/

// Public routes (if needed)
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

// Protected chat routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Chat Rooms
    Route::get('/chat/rooms', [ChatController::class, 'index']);
    Route::post('/chat/rooms/private', [ChatController::class, 'createPrivateChat']);
    Route::post('/chat/rooms/group', [ChatController::class, 'createGroupChat']);
    
    // Messages
    Route::get('/chat/rooms/{roomId}/messages', [ChatController::class, 'getMessages']);
    Route::post('/chat/rooms/{roomId}/messages', [ChatController::class, 'sendMessage']);
    Route::post('/chat/rooms/{roomId}/upload', [ChatController::class, 'uploadFile']);
    
    // Message Actions
    Route::post('/chat/messages/{messageId}/read', [ChatController::class, 'markAsRead']);
    Route::post('/chat/rooms/{roomId}/read-all', [ChatController::class, 'markAllAsRead']);
    Route::put('/chat/messages/{messageId}', [ChatController::class, 'editMessage']);
    Route::delete('/chat/messages/{messageId}', [ChatController::class, 'deleteMessage']);
    
    // Typing Status
    Route::post('/chat/rooms/{roomId}/typing', [ChatController::class, 'updateTypingStatus']);
    Route::get('/chat/rooms/{roomId}/typing', [ChatController::class, 'getTypingUsers']);
});
