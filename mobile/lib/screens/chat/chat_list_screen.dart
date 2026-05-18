import 'package:flutter/material.dart';
import '../models/chat_models.dart';
import '../widgets/chat/chat_room_tile.dart';

class ChatListScreen extends StatefulWidget {
  const ChatListScreen({super.key});

  @override
  State<ChatListScreen> createState() => _ChatListScreenState();
}

class _ChatListScreenState extends State<ChatListScreen> {
  bool _isLoading = true;
  List<ChatRoom> _chatRooms = [];
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadChatRooms();
  }

  Future<void> _loadChatRooms() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      // TODO: Initialize ChatApiService and load rooms
      // final chatApi = ChatApiService(dio: Dio());
      // final rooms = await chatApi.getChatRooms();
      
      // Simulasi data untuk development
      await Future.delayed(const Duration(seconds: 1));
      
      setState(() {
        _chatRooms = [];
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Chat'),
        actions: [
          IconButton(
            icon: const Icon(Icons.add),
            onPressed: () => _showNewChatDialog(context),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _loadChatRooms,
        child: _buildBody(),
      ),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.error_outline, size: 48, color: Colors.red[300]),
            const SizedBox(height: 16),
            Text('Error: $_error', textAlign: TextAlign.center),
            const SizedBox(height: 16),
            ElevatedButton(
              onPressed: _loadChatRooms,
              child: const Text('Retry'),
            ),
          ],
        ),
      );
    }

    if (_chatRooms.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.chat_bubble_outline, size: 64, color: Colors.grey[400]),
            const SizedBox(height: 16),
            Text(
              'Belum ada chat',
              style: TextStyle(
                fontSize: 18,
                color: Colors.grey[600],
              ),
            ),
            const SizedBox(height: 8),
            Text(
              'Mulai chat baru dengan menekan tombol +',
              style: TextStyle(
                fontSize: 14,
                color: Colors.grey[500],
              ),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      itemCount: _chatRooms.length,
      itemBuilder: (context, index) {
        final room = _chatRooms[index];
        return ChatRoomTile(
          room: room,
          onTap: () => _navigateToChatDetail(room),
        );
      },
    );
  }

  void _showNewChatDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('New Chat'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.person_add),
              title: const Text('Private Chat'),
              subtitle: const Text('Chat dengan satu orang'),
              onTap: () {
                Navigator.pop(context);
                // TODO: Navigate to user selection screen
                _showSnackBar('Fitur dalam pengembangan');
              },
            ),
            ListTile(
              leading: const Icon(Icons.group_add),
              title: const Text('Group Chat'),
              subtitle: const Text('Chat dengan banyak orang'),
              onTap: () {
                Navigator.pop(context);
                // TODO: Navigate to group creation screen
                _showSnackBar('Fitur dalam pengembangan');
              },
            ),
          ],
        ),
      ),
    );
  }

  void _navigateToChatDetail(ChatRoom room) {
    // TODO: Navigate to chat detail screen
    Navigator.pushNamed(
      context,
      '/chat-detail',
      arguments: {'roomId': room.id, 'roomName': room.name},
    );
  }

  void _showSnackBar(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }
}
