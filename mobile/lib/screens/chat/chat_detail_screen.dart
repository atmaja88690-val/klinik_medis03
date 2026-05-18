import 'package:flutter/material.dart';
import 'dart:async';
import '../models/chat_models.dart';
import '../services/chat_service.dart';
import '../services/websocket_service.dart';
import '../widgets/chat/message_bubble.dart';
import 'package:dio/dio.dart';

class ChatDetailScreen extends StatefulWidget {
  final int roomId;
  final String roomName;

  const ChatDetailScreen({
    super.key,
    required this.roomId,
    required this.roomName,
  });

  @override
  State<ChatDetailScreen> createState() => _ChatDetailScreenState();
}

class _ChatDetailScreenState extends State<ChatDetailScreen> {
  late ChatApiService _chatApi;
  late WebSocketService _wsService;
  
  bool _isLoading = true;
  List<ChatMessage> _messages = [];
  final TextEditingController _messageController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  
  bool _isTyping = false;
  Timer? _typingTimer;
  List<TypingUser> _typingUsers = [];
  StreamSubscription<ChatMessage>? _messageSubscription;

  @override
  void initState() {
    super.initState();
    _initializeServices();
    _loadMessages();
    _joinRoom();
  }

  void _initializeServices() {
    _chatApi = ChatApiService(dio: Dio());
    _wsService = WebSocketService();
  }

  Future<void> _loadMessages() async {
    setState(() => _isLoading = true);

    try {
      final messages = await _chatApi.getMessages(widget.roomId, limit: 50);
      setState(() {
        _messages = messages;
        _isLoading = false;
      });
      
      // Scroll to bottom after loading
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _scrollToBottom();
      });
    } catch (e) {
      setState(() => _isLoading = false);
      _showSnackBar('Gagal memuat pesan: $e');
    }
  }

  void _joinRoom() {
    if (!_wsService.isConnected) {
      // TODO: Initialize WebSocket with proper userId and token
      // await _wsService.connect(serverUrl: 'http://localhost:3001', userId: currentUserId, token: authToken);
    }
    
    _wsService.joinRoom(widget.roomId);
    
    // Listen for new messages
    _messageSubscription = _wsService.getMessageStream(widget.roomId).listen((message) {
      setState(() {
        _messages.add(message);
      });
      _scrollToBottom();
    });
  }

  void _leaveRoom() {
    _messageSubscription?.cancel();
    _wsService.leaveRoom(widget.roomId);
  }

  @override
  void dispose() {
    _leaveRoom();
    _messageController.dispose();
    _scrollController.dispose();
    _typingTimer?.cancel();
    super.dispose();
  }

  void _sendMessage() async {
    final text = _messageController.text.trim();
    if (text.isEmpty) return;

    // Clear input
    _messageController.clear();
    setState(() => _isTyping = false);
    _typingTimer?.cancel();

    try {
      // Send via API (save to database)
      await _chatApi.sendMessage(widget.roomId, text);
      
      // Send via WebSocket (real-time broadcast)
      _wsService.sendMessage(
        roomId: widget.roomId,
        message: text,
      );

      // Mark typing as stopped
      _wsService.sendTypingStatus(roomId: widget.roomId, isTyping: false);
    } catch (e) {
      _showSnackBar('Gagal mengirim pesan: $e');
    }
  }

  void _onTextChanged(String text) {
    final isTypingNow = text.isNotEmpty;
    
    if (isTypingNow != _isTyping) {
      setState(() => _isTyping = isTypingNow);
      _wsService.sendTypingStatus(roomId: widget.roomId, isTyping: isTypingNow);
    }

    // Debounce typing status
    _typingTimer?.cancel();
    _typingTimer = Timer(const Duration(seconds: 2), () {
      if (_isTyping) {
        setState(() => _isTyping = false);
        _wsService.sendTypingStatus(roomId: widget.roomId, isTyping: false);
      }
    });
  }

  void _scrollToBottom() {
    if (_scrollController.hasClients) {
      _scrollController.animateTo(
        _scrollController.position.maxScrollExtent,
        duration: const Duration(milliseconds: 300),
        curve: Curves.easeOut,
      );
    }
  }

  void _markAsRead(int messageId) async {
    try {
      await _chatApi.markMessageAsRead(messageId);
      _wsService.markMessageAsRead(roomId: widget.roomId, messageId: messageId);
    } catch (e) {
      print('Error marking message as read: $e');
    }
  }

  void _showMessageOptions(ChatMessage message) {
    showModalBottomSheet(
      context: context,
      builder: (context) => SafeArea(
        child: Wrap(
          children: [
            if (message.sender.id == _getCurrentUserId()) ...[
              ListTile(
                leading: const Icon(Icons.edit),
                title: const Text('Edit Pesan'),
                onTap: () {
                  Navigator.pop(context);
                  _editMessage(message);
                },
              ),
              ListTile(
                leading: const Icon(Icons.delete, color: Colors.red),
                title: const Text('Hapus Pesan', style: TextStyle(color: Colors.red)),
                onTap: () {
                  Navigator.pop(context);
                  _deleteMessage(message);
                },
              ),
            ],
            ListTile(
              leading: const Icon(Icons.info_outline),
              title: const Text('Info Pesan'),
              onTap: () {
                Navigator.pop(context);
                _showMessageInfo(message);
              },
            ),
          ],
        ),
      ),
    );
  }

  void _editMessage(ChatMessage message) async {
    final result = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Edit Pesan'),
        content: TextField(
          controller: TextEditingController(text: message.message),
          maxLines: 3,
          decoration: const InputDecoration(hintText: 'Pesan'),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, message.message),
            child: const Text('Simpan'),
          ),
        ],
      ),
    );

    if (result != null && result != message.message) {
      try {
        await _chatApi.editMessage(message.id, result);
        _showSnackBar('Pesan berhasil diedit');
      } catch (e) {
        _showSnackBar('Gagal mengedit pesan: $e');
      }
    }
  }

  void _deleteMessage(ChatMessage message) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus Pesan'),
        content: const Text('Apakah Anda yakin ingin menghapus pesan ini?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      try {
        await _chatApi.deleteMessage(message.id);
        setState(() {
          _messages.removeWhere((m) => m.id == message.id);
        });
        _showSnackBar('Pesan berhasil dihapus');
      } catch (e) {
        _showSnackBar('Gagal menghapus pesan: $e');
      }
    }
  }

  void _showMessageInfo(ChatMessage message) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Info Pesan'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Pengirim: ${message.sender.name}'),
            const SizedBox(height: 8),
            Text('Waktu: ${_formatDateTime(message.createdAt)}'),
            if (message.isEdited) ...[
              const SizedBox(height: 8),
              Text('Diedit: ${message.editedAt != null ? _formatDateTime(message.editedAt!) : '-'}'),
            ],
            const SizedBox(height: 8),
            Text('Status: ${message.readAt != null ? 'Dibaca' : (message.deliveredAt != null ? 'Terkirim' : 'Terkirim')}'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Tutup'),
          ),
        ],
      ),
    );
  }

  int _getCurrentUserId() {
    // TODO: Get current user ID from auth service
    return 1;
  }

  String _formatDateTime(DateTime dt) {
    return '${dt.day}/${dt.month}/${dt.year} ${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}';
  }

  void _showSnackBar(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(widget.roomName, style: const TextStyle(fontSize: 16)),
            if (_typingUsers.isNotEmpty)
              Text(
                '${_typingUsers.map((u) => u.name.split(' ').first).join(', ')} sedang mengetik...',
                style: TextStyle(fontSize: 12, color: Colors.grey[400]),
              ),
          ],
        ),
      ),
      body: Column(
        children: [
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _buildMessageList(),
          ),
          _buildInputArea(),
        ],
      ),
    );
  }

  Widget _buildMessageList() {
    return ListView.builder(
      controller: _scrollController,
      padding: const EdgeInsets.all(8),
      itemCount: _messages.length,
      itemBuilder: (context, index) {
        final message = _messages[index];
        final isMe = message.sender.id == _getCurrentUserId();
        
        return MessageBubble(
          message: message,
          isMe: isMe,
          onLongPress: () => _showMessageOptions(message),
          onTap: () => _markAsRead(message.id),
        );
      },
    );
  }

  Widget _buildInputArea() {
    return Container(
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.1),
            blurRadius: 4,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: Row(
        children: [
          IconButton(
            icon: const Icon(Icons.attach_file),
            onPressed: () => _showAttachmentOptions(),
          ),
          Expanded(
            child: TextField(
              controller: _messageController,
              onChanged: _onTextChanged,
              decoration: InputDecoration(
                hintText: 'Tulis pesan...',
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(24),
                  borderSide: BorderSide.none,
                ),
                filled: true,
                fillColor: Colors.grey[200],
                contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              ),
              maxLines: null,
              textCapitalization: TextCapitalization.sentences,
            ),
          ),
          const SizedBox(width: 8),
          CircleAvatar(
            backgroundColor: Colors.blue,
            child: IconButton(
              icon: const Icon(Icons.send, size: 20, color: Colors.white),
              onPressed: _sendMessage,
            ),
          ),
        ],
      ),
    );
  }

  void _showAttachmentOptions() {
    showModalBottomSheet(
      context: context,
      builder: (context) => SafeArea(
        child: Wrap(
          children: [
            ListTile(
              leading: const Icon(Icons.camera_alt),
              title: const Text('Kamera'),
              onTap: () {
                Navigator.pop(context);
                // TODO: Open camera
                _showSnackBar('Fitur kamera dalam pengembangan');
              },
            ),
            ListTile(
              leading: const Icon(Icons.photo_library),
              title: const Text('Galeri'),
              onTap: () {
                Navigator.pop(context);
                // TODO: Open gallery
                _showSnackBar('Fitur galeri dalam pengembangan');
              },
            ),
            ListTile(
              leading: const Icon(Icons.folder),
              title: const Text('File'),
              onTap: () {
                Navigator.pop(context);
                // TODO: Open file picker
                _showSnackBar('Fitur file dalam pengembangan');
              },
            ),
          ],
        ),
      ),
    );
  }
}
