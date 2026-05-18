// Chat Room Model
class ChatRoom {
  final int id;
  final String name;
  final String type;
  final String? avatar;
  final Map<String, dynamic> createdBy;
  final int participantsCount;
  final int unreadCount;
  final LatestMessage? latestMessage;
  final DateTime updatedAt;

  ChatRoom({
    required this.id,
    required this.name,
    required this.type,
    this.avatar,
    required this.createdBy,
    required this.participantsCount,
    required this.unreadCount,
    this.latestMessage,
    required this.updatedAt,
  });

  factory ChatRoom.fromJson(Map<String, dynamic> json) {
    return ChatRoom(
      id: json['id'] as int,
      name: json['name'] as String,
      type: json['type'] as String,
      avatar: json['avatar'] as String?,
      createdBy: json['created_by'] as Map<String, dynamic>? ?? {},
      participantsCount: json['participants_count'] as int? ?? 0,
      unreadCount: json['unread_count'] as int? ?? 0,
      latestMessage: json['latest_message'] != null
          ? LatestMessage.fromJson(json['latest_message'])
          : null,
      updatedAt: DateTime.parse(json['updated_at'] as String),
    );
  }
}

// Latest Message in a chat room
class LatestMessage {
  final int id;
  final String message;
  final String messageType;
  final String senderName;
  final DateTime createdAt;

  LatestMessage({
    required this.id,
    required this.message,
    required this.messageType,
    required this.senderName,
    required this.createdAt,
  });

  factory LatestMessage.fromJson(Map<String, dynamic> json) {
    return LatestMessage(
      id: json['id'] as int,
      message: json['message'] as String? ?? '',
      messageType: json['message_type'] as String? ?? 'text',
      senderName: json['sender_name'] as String? ?? '',
      createdAt: DateTime.parse(json['created_at'] as String),
    );
  }
}

// Chat Message Model
class ChatMessage {
  final int id;
  final int chatRoomId;
  final MessageSender sender;
  final String message;
  final String messageType;
  final String? attachmentUrl;
  final String? attachmentName;
  final String? attachmentMime;
  final int? attachmentSize;
  final bool isEdited;
  final DateTime? editedAt;
  final DateTime? readAt;
  final DateTime? deliveredAt;
  final DateTime createdAt;
  final List<int> readBy;

  ChatMessage({
    required this.id,
    required this.chatRoomId,
    required this.sender,
    required this.message,
    required this.messageType,
    this.attachmentUrl,
    this.attachmentName,
    this.attachmentMime,
    this.attachmentSize,
    this.isEdited = false,
    this.editedAt,
    this.readAt,
    this.deliveredAt,
    required this.createdAt,
    this.readBy = const [],
  });

  factory ChatMessage.fromJson(Map<String, dynamic> json) {
    return ChatMessage(
      id: json['id'] as int,
      chatRoomId: json['chat_room_id'] as int,
      sender: MessageSender.fromJson(json['sender']),
      message: json['message'] as String? ?? '',
      messageType: json['message_type'] as String? ?? 'text',
      attachmentUrl: json['attachment_url'] as String?,
      attachmentName: json['attachment_name'] as String?,
      attachmentMime: json['attachment_mime'] as String?,
      attachmentSize: json['attachment_size'] as int?,
      isEdited: json['is_edited'] as bool? ?? false,
      editedAt: json['edited_at'] != null 
          ? DateTime.parse(json['edited_at'] as String) 
          : null,
      readAt: json['read_at'] != null 
          ? DateTime.parse(json['read_at'] as String) 
          : null,
      deliveredAt: json['delivered_at'] != null 
          ? DateTime.parse(json['delivered_at'] as String) 
          : null,
      createdAt: DateTime.parse(json['created_at'] as String),
      readBy: (json['read_by'] as List<dynamic>?)?.map((e) => e as int).toList() ?? [],
    );
  }

  bool get isImage => messageType == 'image';
  bool get isFile => messageType == 'file';
  bool get isText => messageType == 'text';
}

// Message Sender
class MessageSender {
  final int id;
  final String name;
  final String email;

  MessageSender({
    required this.id,
    required this.name,
    required this.email,
  });

  factory MessageSender.fromJson(Map<String, dynamic> json) {
    return MessageSender(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      email: json['email'] as String? ?? '',
    );
  }
}

// Typing User
class TypingUser {
  final int id;
  final String name;
  final String email;

  TypingUser({
    required this.id,
    required this.name,
    required this.email,
  });

  factory TypingUser.fromJson(Map<String, dynamic> json) {
    return TypingUser(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      email: json['email'] as String? ?? '',
    );
  }
}

// WebSocket Event
class WebSocketEvent {
  final String event;
  final int chatRoomId;
  final Map<String, dynamic> data;

  WebSocketEvent({
    required this.event,
    required this.chatRoomId,
    required this.data,
  });

  factory WebSocketEvent.fromJson(Map<String, dynamic> json) {
    return WebSocketEvent(
      event: json['event'] as String,
      chatRoomId: json['chat_room_id'] as int,
      data: json,
    );
  }
}
