import 'package:flutter/material.dart';
import '../models/chat_models.dart';

class ChatRoomTile extends StatelessWidget {
  final ChatRoom room;
  final VoidCallback onTap;

  const ChatRoomTile({
    super.key,
    required this.room,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return ListTile(
      leading: _buildAvatar(),
      title: Text(
        room.name,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(fontWeight: FontWeight.w500),
      ),
      subtitle: Row(
        children: [
          if (room.latestMessage != null) ...[
            Expanded(
              child: Text(
                _formatLatestMessage(room.latestMessage!),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  color: Colors.grey[600],
                  fontSize: 13,
                ),
              ),
            ),
            const SizedBox(width: 8),
          ],
          Text(
            _formatTime(room.updatedAt),
            style: TextStyle(
              color: Colors.grey[500],
              fontSize: 12,
            ),
          ),
        ],
      ),
      trailing: room.unreadCount > 0
          ? Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: Colors.blue,
                borderRadius: BorderRadius.circular(12),
              ),
              constraints: const BoxConstraints(minWidth: 20),
              child: Text(
                room.unreadCount > 99 ? '99+' : room.unreadCount.toString(),
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                ),
                textAlign: TextAlign.center,
              ),
            )
          : null,
      onTap: onTap,
    );
  }

  Widget _buildAvatar() {
    if (room.type == 'group') {
      return CircleAvatar(
        backgroundColor: Colors.blue[100],
        child: Icon(
          Icons.group,
          color: Colors.blue[700],
          size: 20,
        ),
      );
    }

    // Private chat - show first letter of name
    final firstLetter = room.name.isNotEmpty ? room.name[0].toUpperCase() : '?';
    return CircleAvatar(
      backgroundColor: Colors.green[100],
      child: Text(
        firstLetter,
        style: TextStyle(
          color: Colors.green[700],
          fontWeight: FontWeight.bold,
          fontSize: 16,
        ),
      ),
    );
  }

  String _formatLatestMessage(LatestMessage message) {
    if (message.messageType == 'image') {
      return '📷 ${message.senderName}: Mengirim gambar';
    } else if (message.messageType == 'file') {
      return '📎 ${message.senderName}: Mengirim file';
    } else {
      return '${message.senderName}: ${message.message}';
    }
  }

  String _formatTime(DateTime time) {
    final now = DateTime.now();
    final difference = now.difference(time);

    if (difference.inDays == 0) {
      return '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';
    } else if (difference.inDays == 1) {
      return 'Kemarin';
    } else if (difference.inDays < 7) {
      return '${difference.inDays} hari lalu';
    } else {
      return '${time.day}/${time.month}/${time.year}';
    }
  }
}
