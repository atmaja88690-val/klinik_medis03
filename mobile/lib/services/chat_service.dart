import 'dart:convert';
import 'package:dio/dio.dart';
import '../models/chat_models.dart';

class ChatApiService {
  final Dio _dio;
  final String baseUrl;

  ChatApiService({required Dio dio, this.baseUrl = '/api'}) : _dio = dio;

  // Get all chat rooms for current user
  Future<List<ChatRoom>> getChatRooms({int limit = 50}) async {
    try {
      final response = await _dio.get('$baseUrl/chat/rooms', queryParameters: {'limit': limit});
      
      if (response.statusCode == 200 && response.data['success'] == true) {
        return (response.data['data'] as List)
            .map((json) => ChatRoom.fromJson(json))
            .toList();
      }
      throw Exception('Failed to load chat rooms');
    } catch (e) {
      throw Exception('Error loading chat rooms: $e');
    }
  }

  // Create private chat with another user
  Future<ChatRoom> createPrivateChat(int userId) async {
    try {
      final response = await _dio.post('$baseUrl/chat/rooms/private', data: {'user_id': userId});
      
      if (response.statusCode == 200 && response.data['success'] == true) {
        return ChatRoom(
          id: response.data['data']['id'],
          name: response.data['data']['name'],
          type: response.data['data']['type'],
          createdBy: {},
          participantsCount: 2,
          unreadCount: 0,
          updatedAt: DateTime.parse(response.data['data']['created_at']),
        );
      }
      throw Exception('Failed to create private chat');
    } catch (e) {
      throw Exception('Error creating private chat: $e');
    }
  }

  // Create group chat
  Future<ChatRoom> createGroupChat(String name, List<int> participantIds) async {
    try {
      final response = await _dio.post('$baseUrl/chat/rooms/group', data: {
        'name': name,
        'participant_ids': participantIds,
      });
      
      if (response.statusCode == 201 && response.data['success'] == true) {
        return ChatRoom(
          id: response.data['data']['id'],
          name: response.data['data']['name'],
          type: response.data['data']['type'],
          createdBy: {},
          participantsCount: participantIds.length + 1,
          unreadCount: 0,
          updatedAt: DateTime.parse(response.data['data']['created_at']),
        );
      }
      throw Exception('Failed to create group chat');
    } catch (e) {
      throw Exception('Error creating group chat: $e');
    }
  }

  // Get messages in a room
  Future<List<ChatMessage>> getMessages(int roomId, {int limit = 50, int? beforeId}) async {
    try {
      final params = {'limit': limit};
      if (beforeId != null) params['before_id'] = beforeId;
      
      final response = await _dio.get('$baseUrl/chat/rooms/$roomId/messages', queryParameters: params);
      
      if (response.statusCode == 200 && response.data['success'] == true) {
        return (response.data['data'] as List)
            .map((json) => ChatMessage.fromJson(json))
            .toList();
      }
      throw Exception('Failed to load messages');
    } catch (e) {
      throw Exception('Error loading messages: $e');
    }
  }

  // Send text message
  Future<ChatMessage> sendMessage(int roomId, String message) async {
    try {
      final response = await _dio.post('$baseUrl/chat/rooms/$roomId/messages', data: {
        'message': message,
        'message_type': 'text',
      });
      
      if (response.statusCode == 200 && response.data['success'] == true) {
        return ChatMessage.fromJson(response.data['data']);
      }
      throw Exception('Failed to send message');
    } catch (e) {
      throw Exception('Error sending message: $e');
    }
  }

  // Mark message as read
  Future<void> markMessageAsRead(int messageId) async {
    try {
      await _dio.post('$baseUrl/chat/messages/$messageId/read');
    } catch (e) {
      throw Exception('Error marking message as read: $e');
    }
  }

  // Mark all messages in room as read
  Future<void> markAllMessagesAsRead(int roomId) async {
    try {
      await _dio.post('$baseUrl/chat/rooms/$roomId/read-all');
    } catch (e) {
      throw Exception('Error marking all messages as read: $e');
    }
  }

  // Update typing status
  Future<void> updateTypingStatus(int roomId, bool isTyping) async {
    try {
      await _dio.post('$baseUrl/chat/rooms/$roomId/typing', data: {'is_typing': isTyping});
    } catch (e) {
      // Don't throw error for typing status - it's not critical
      print('Error updating typing status: $e');
    }
  }

  // Get typing users
  Future<List<TypingUser>> getTypingUsers(int roomId) async {
    try {
      final response = await _dio.get('$baseUrl/chat/rooms/$roomId/typing');
      
      if (response.statusCode == 200 && response.data['success'] == true) {
        return (response.data['data'] as List)
            .map((json) => TypingUser.fromJson(json))
            .toList();
      }
      return [];
    } catch (e) {
      return [];
    }
  }

  // Edit message
  Future<ChatMessage> editMessage(int messageId, String newMessage) async {
    try {
      final response = await _dio.put('$baseUrl/chat/messages/$messageId', data: {
        'message': newMessage,
      });
      
      if (response.statusCode == 200 && response.data['success'] == true) {
        return ChatMessage.fromJson(response.data['data']);
      }
      throw Exception('Failed to edit message');
    } catch (e) {
      throw Exception('Error editing message: $e');
    }
  }

  // Delete message
  Future<void> deleteMessage(int messageId) async {
    try {
      await _dio.delete('$baseUrl/chat/messages/$messageId');
    } catch (e) {
      throw Exception('Error deleting message: $e');
    }
  }

  // Upload file
  Future<Map<String, dynamic>> uploadFile(int roomId, String filePath) async {
    try {
      final formData = FormData.fromMap({
        'file': await MultipartFile.fromFile(filePath),
      });
      
      final response = await _dio.post('$baseUrl/chat/rooms/$roomId/upload', data: formData);
      
      if (response.statusCode == 200 && response.data['success'] == true) {
        return response.data['data'];
      }
      throw Exception('Failed to upload file');
    } catch (e) {
      throw Exception('Error uploading file: $e');
    }
  }
}
