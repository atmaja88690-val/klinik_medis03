import 'dart:async';
import 'dart:convert';
import 'package:socket_io_client/socket_io_client.dart' as IO;
import '../models/chat_models.dart';

typedef MessageCallback = void Function(ChatMessage message);
typedef TypingCallback = void Function(List<TypingUser> typingUsers);
typedef UserStatusCallback = void Function(int userId, bool isOnline);

class WebSocketService {
  static final WebSocketService _instance = WebSocketService._internal();
  factory WebSocketService() => _instance;
  WebSocketService._internal();

  IO.Socket? _socket;
  bool _isConnected = false;
  int? _currentUserId;
  
  final _messageControllers = <int, StreamController<ChatMessage>>{};
  final _typingControllers = <int, StreamController<List<TypingUser>>>{};
  final _connectionController = StreamController<bool>.broadcast();

  Stream<bool> get connectionStream => _connectionController.stream;
  bool get isConnected => _isConnected;

  // Initialize WebSocket connection
  Future<void> connect({
    required String serverUrl,
    required int userId,
    String? token,
  }) async {
    if (_socket?.connected ?? false) {
      await disconnect();
    }

    _currentUserId = userId;

    try {
      _socket = IO.io(serverUrl, <String, dynamic>{
        'transports': ['websocket', 'polling'],
        'autoConnect': true,
        'auth': {
          'userId': userId.toString(),
          if (token != null) 'token': token,
        },
      });

      _socket!.onConnect((_) {
        print('✅ WebSocket connected');
        _isConnected = true;
        _connectionController.add(true);
      });

      _socket!.onDisconnect((_) {
        print('❌ WebSocket disconnected');
        _isConnected = false;
        _connectionController.add(false);
      });

      _socket!.onError((error) {
        print('WebSocket error: $error');
      });

      // Listen for chat events
      _socket!.on('chat_event', (data) {
        _handleChatEvent(data);
      });

      // Listen for user joined
      _socket!.on('user_joined', (data) {
        print('User joined room: ${data['roomId']}');
      });

      // Listen for user left
      _socket!.on('user_left', (data) {
        print('User left room: ${data['roomId']}');
      });

      // Listen for online users
      _socket!.on('online_users', (data) {
        print('Online users in room ${data['roomId']}: ${data['count']}');
      });

    } catch (e) {
      print('Failed to connect to WebSocket: $e');
      rethrow;
    }
  }

  // Handle incoming chat events
  void _handleChatEvent(dynamic data) {
    try {
      final event = data['event'] as String;
      final roomId = data['chat_room_id'] as int;

      switch (event) {
        case 'new_message':
          final message = ChatMessage.fromJson(data['message']);
          if (_messageControllers.containsKey(roomId)) {
            _messageControllers[roomId]!.add(message);
          }
          break;

        case 'typing_status':
          // Handle typing status update
          final userId = data['user_id'] as int;
          final isTyping = data['is_typing'] as bool;
          // You can broadcast this to UI
          break;

        case 'message_read':
          // Handle read receipt
          final messageId = data['message_id'] as int;
          final userId = data['user_id'] as int;
          // Update message status in UI
          break;

        case 'message_edited':
          final message = ChatMessage.fromJson(data['message']);
          if (_messageControllers.containsKey(roomId)) {
            _messageControllers[roomId]!.add(message);
          }
          break;

        case 'message_deleted':
          // Handle message deletion
          final messageId = data['message_id'] as int;
          // Remove message from UI
          break;
      }
    } catch (e) {
      print('Error handling chat event: $e');
    }
  }

  // Join a chat room
  void joinRoom(int roomId) {
    if (!_isConnected || _socket == null) return;
    
    _socket!.emit('join_room', roomId);
    print('Joined room: $roomId');

    // Create stream controllers for this room if not exists
    if (!_messageControllers.containsKey(roomId)) {
      _messageControllers[roomId] = StreamController<ChatMessage>.broadcast();
    }
    if (!_typingControllers.containsKey(roomId)) {
      _typingControllers[roomId] = StreamController<List<TypingUser>>.broadcast();
    }
  }

  // Leave a chat room
  void leaveRoom(int roomId) {
    if (!_isConnected || _socket == null) return;
    
    _socket!.emit('leave_room', roomId);
    print('Left room: $roomId');

    // Clean up controllers
    _messageControllers[roomId]?.close();
    _typingControllers[roomId]?.close();
    _messageControllers.remove(roomId);
    _typingControllers.remove(roomId);
  }

  // Send message via WebSocket
  void sendMessage({
    required int roomId,
    required String message,
    String messageType = 'text',
    int? senderId,
  }) {
    if (!_isConnected || _socket == null) return;

    _socket!.emit('send_message', {
      'roomId': roomId,
      'message': message,
      'messageType': messageType,
      'senderId': senderId ?? _currentUserId,
    });
  }

  // Update typing status
  void sendTypingStatus({
    required int roomId,
    required bool isTyping,
  }) {
    if (!_isConnected || _socket == null) return;

    _socket!.emit('typing', {
      'roomId': roomId,
      'isTyping': isTyping,
    });
  }

  // Mark message as read
  void markMessageAsRead({
    required int roomId,
    required int messageId,
  }) {
    if (!_isConnected || _socket == null) return;

    _socket!.emit('mark_read', {
      'roomId': roomId,
      'messageId': messageId,
    });
  }

  // Get message stream for a room
  Stream<ChatMessage> getMessageStream(int roomId) {
    if (!_messageControllers.containsKey(roomId)) {
      _messageControllers[roomId] = StreamController<ChatMessage>.broadcast();
    }
    return _messageControllers[roomId]!.stream;
  }

  // Disconnect from WebSocket
  Future<void> disconnect() async {
    // Close all stream controllers
    for (var controller in _messageControllers.values) {
      controller.close();
    }
    for (var controller in _typingControllers.values) {
      controller.close();
    }
    _messageControllers.clear();
    _typingControllers.clear();

    _socket?.disconnect();
    _socket = null;
    _isConnected = false;
    _currentUserId = null;
    
    print('WebSocket disconnected');
  }
}
