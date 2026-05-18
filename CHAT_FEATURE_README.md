# BSI Clinic - Chat Feature Implementation

Fitur chat real-time yang terintegrasi dengan:
- **Backend**: Node.js + Laravel (PHP) + MySQL + Redis
- **Frontend Mobile**: Flutter (Dart)
- **Frontend Web**: Modern Angular (TypeScript)
- **Real-time**: WebSocket (Socket.IO) + Redis Pub/Sub

## 📁 Struktur File

### Backend (Laravel + Node.js)

```
backend/
├── app/
│   ├── Models/
│   │   ├── ChatRoom.php              # Model room chat
│   │   ├── ChatRoomParticipant.php   # Model peserta room
│   │   ├── ChatMessage.php           # Model pesan chat
│   │   └── ChatMessageRead.php       # Model read status
│   ├── Services/
│   │   └── ChatService.php           # Business logic chat
│   └── Http/Controllers/Api/
│       └── ChatController.php        # API endpoints
├── database/migrations/
│   └── 2026_04_27_020000_create_chats_tables.php
└── routes/
    └── api.php                       # API routes
```

### WebSocket Server (Node.js)

```
websocket/
├── package.json
└── server.js                         # Socket.IO server
```

### Mobile (Flutter)

```
mobile/
├── lib/
│   ├── models/
│   │   └── chat_models.dart          # Data models
│   ├── services/
│   │   ├── chat_service.dart         # API service
│   │   └── websocket_service.dart    # WebSocket service
│   ├── screens/chat/                 # Chat UI screens
│   └── widgets/chat/                 # Chat UI components
└── pubspec.yaml
```

## 🚀 Cara Menjalankan

### 1. Setup Database Migration

```bash
cd backend
php artisan migrate
```

### 2. Konfigurasi Redis di `.env`

```env
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null

BROADCAST_DRIVER=redis
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
```

### 3. Jalankan WebSocket Server

```bash
cd websocket
npm install
npm start
```

Server akan berjalan di `http://localhost:3001`

### 4. Install Dependencies Flutter

```bash
cd mobile
flutter pub get
```

## 📡 API Endpoints

### Chat Rooms
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/chat/rooms` | Get semua chat rooms user |
| POST | `/api/chat/rooms/private` | Buat private chat |
| POST | `/api/chat/rooms/group` | Buat group chat |

### Messages
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/chat/rooms/{roomId}/messages` | Get messages dalam room |
| POST | `/api/chat/rooms/{roomId}/messages` | Kirim pesan text |
| POST | `/api/chat/rooms/{roomId}/upload` | Upload file/image |
| PUT | `/api/chat/messages/{messageId}` | Edit pesan |
| DELETE | `/api/chat/messages/{messageId}` | Hapus pesan |

### Read Status
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/chat/messages/{messageId}/read` | Mark message as read |
| POST | `/api/chat/rooms/{roomId}/read-all` | Mark all as read |

### Typing Status
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/chat/rooms/{roomId}/typing` | Update typing status |
| GET | `/api/chat/rooms/{roomId}/typing` | Get users yang sedang typing |

## 🔌 WebSocket Events

### Client → Server

```javascript
// Join room
socket.emit('join_room', roomId);

// Leave room
socket.emit('leave_room', roomId);

// Send message
socket.emit('send_message', {
  roomId,
  message,
  messageType: 'text',
  senderId
});

// Typing status
socket.emit('typing', { roomId, isTyping });

// Mark as read
socket.emit('mark_read', { roomId, messageId });
```

### Server → Client

```javascript
// New message received
socket.on('chat_event', (data) => {
  if (data.event === 'new_message') {
    // Handle new message
  }
});

// User joined room
socket.on('user_joined', (data) => {});

// User left room
socket.on('user_left', (data) => {});

// Online users count
socket.on('online_users', (data) => {});
```

## 📱 Flutter Usage Example

```dart
// Initialize services
final chatApi = ChatApiService(dio: Dio());
final wsService = WebSocketService();

// Connect to WebSocket
await wsService.connect(
  serverUrl: 'http://localhost:3001',
  userId: currentUserId,
  token: authToken,
);

// Join a room
wsService.joinRoom(roomId);

// Listen for new messages
wsService.getMessageStream(roomId).listen((message) {
  setState(() {
    messages.add(message);
  });
});

// Send message
await chatApi.sendMessage(roomId, 'Hello!');
wsService.sendMessage(
  roomId: roomId,
  message: 'Hello!',
);

// Update typing status
wsService.sendTypingStatus(roomId: roomId, isTyping: true);

// Mark as read
await chatApi.markMessageAsRead(messageId);
wsService.markMessageAsRead(roomId: roomId, messageId: messageId);
```

## 🔧 Fitur yang Tersedia

✅ Private chat (1-on-1)
✅ Group chat
✅ Text messages
✅ Image/File attachments
✅ Real-time messaging (WebSocket)
✅ Typing indicators
✅ Read receipts
✅ Message editing
✅ Message deletion (soft delete)
✅ Unread message count
✅ Online/offline status
✅ Redis integration untuk scaling
✅ Laravel API integration

## 🛠️ Tech Stack

- **Database**: MySQL (penyimpanan pesan)
- **Cache/PubSub**: Redis (real-time sync)
- **Backend API**: Laravel 11 (PHP 8.3+)
- **WebSocket**: Node.js + Socket.IO
- **Mobile**: Flutter 3.x
- **Web**: Angular 17+ (ready untuk integrasi)

## 📝 Notes

1. Pastikan Redis sudah terinstall dan berjalan
2. WebSocket server harus dijalankan terpisah dari Laravel
3. Untuk production, gunakan environment variables untuk konfigurasi
4. Implementasi Angular tersedia dengan struktur yang sama seperti Flutter

## 🔐 Security

- Authentication menggunakan Laravel Sanctum
- Room access validation (hanya participant yang bisa akses)
- Message ownership validation (hanya sender yang bisa edit/delete)
- CORS configured untuk WebSocket

---

**Created for BSI Clinic Project**
