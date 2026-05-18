import { Server } from 'socket.io';
import { createClient } from 'redis';
import cors from 'cors';
import dotenv from 'dotenv';
import http from 'http';

dotenv.config();

const PORT = process.env.WEBSOCKET_PORT || 3001;
const REDIS_HOST = process.env.REDIS_HOST || '127.0.0.1';
const REDIS_PORT = process.env.REDIS_PORT || 6379;
const REDIS_PASSWORD = process.env.REDIS_PASSWORD || null;

// Create HTTP server
const server = http.createServer((req, res) => {
  res.writeHead(200, { 'Content-Type': 'text/plain' });
  res.end('BSI Clinic WebSocket Server is running');
});

// Initialize Socket.IO with CORS
const io = new Server(server, {
  cors: {
    origin: ['http://localhost:4200', 'http://localhost:3000', 'http://localhost:8080'],
    methods: ['GET', 'POST'],
    credentials: true
  },
  transports: ['websocket', 'polling']
});

// Redis client for pub/sub
let redisSubscriber;
let redisPublisher;

async function initializeRedis() {
  try {
    const redisOptions = {
      socket: {
        host: REDIS_HOST,
        port: REDIS_PORT
      }
    };

    if (REDIS_PASSWORD) {
      redisOptions.password = REDIS_PASSWORD;
    }

    // Publisher client
    redisPublisher = createClient(redisOptions);
    
    // Subscriber client
    redisSubscriber = createClient(redisOptions);

    redisPublisher.on('error', (err) => console.error('Redis Publisher Error:', err));
    redisSubscriber.on('error', (err) => console.error('Redis Subscriber Error:', err));

    await redisPublisher.connect();
    await redisSubscriber.connect();

    console.log('✅ Redis connected successfully');

    // Subscribe to chat channels
    await redisSubscriber.pSubscribe('chat:*', (message, channel) => {
      try {
        const data = JSON.parse(message);
        const roomId = channel.split(':')[1];
        
        // Broadcast to all clients in the room
        io.to(`room:${roomId}`).emit('chat_event', data);
      } catch (error) {
        console.error('Error processing Redis message:', error);
      }
    });

  } catch (error) {
    console.error('Failed to connect to Redis:', error.message);
    console.log('Running without Redis - messages won\'t be synced with Laravel');
  }
}

// Store user-socket mapping
const userSockets = new Map(); // userId -> Set of socketIds
const socketRooms = new Map(); // socketId -> Set of roomIds

io.use((socket, next) => {
  // Authentication middleware
  const token = socket.handshake.auth.token;
  const userId = socket.handshake.auth.userId;

  if (!userId) {
    return next(new Error('Authentication required'));
  }

  socket.userId = userId;
  socket.token = token;
  next();
});

io.on('connection', (socket) => {
  console.log(`🔌 User ${socket.userId} connected: ${socket.id}`);

  // Add user to their personal channel
  socket.join(`user:${socket.userId}`);
  
  // Track user's sockets
  if (!userSockets.has(socket.userId)) {
    userSockets.set(socket.userId, new Set());
  }
  userSockets.get(socket.userId).add(socket.id);

  // Join chat room
  socket.on('join_room', (roomId) => {
    socket.join(`room:${roomId}`);
    
    if (!socketRooms.has(socket.id)) {
      socketRooms.set(socket.id, new Set());
    }
    socketRooms.get(socket.id).add(roomId);

    console.log(`User ${socket.userId} joined room ${roomId}`);
    
    // Notify others in the room
    socket.to(`room:${roomId}`).emit('user_joined', {
      roomId,
      userId: socket.userId,
      timestamp: new Date().toISOString()
    });
  });

  // Leave chat room
  socket.on('leave_room', (roomId) => {
    socket.leave(`room:${roomId}`);
    
    if (socketRooms.has(socket.id)) {
      socketRooms.get(socket.id).delete(roomId);
    }

    console.log(`User ${socket.userId} left room ${roomId}`);
    
    // Notify others in the room
    socket.to(`room:${roomId}`).emit('user_left', {
      roomId,
      userId: socket.userId,
      timestamp: new Date().toISOString()
    });
  });

  // Send message (for real-time only, also saved via API)
  socket.on('send_message', async (data) => {
    const { roomId, message, messageType, senderId } = data;
    
    const messageData = {
      event: 'new_message',
      chat_room_id: roomId,
      message: {
        id: Date.now(), // Temporary ID until saved to DB
        sender_id: senderId || socket.userId,
        message,
        message_type: messageType || 'text',
        created_at: new Date().toISOString()
      }
    };

    // Broadcast to room
    io.to(`room:${roomId}`).emit('chat_event', messageData);

    // Publish to Redis for Laravel integration
    if (redisPublisher) {
      try {
        await redisPublisher.publish(`chat:${roomId}`, JSON.stringify(messageData));
      } catch (error) {
        console.error('Error publishing to Redis:', error);
      }
    }
  });

  // Typing status
  socket.on('typing', (data) => {
    const { roomId, isTyping } = data;
    
    const typingData = {
      event: 'typing_status',
      chat_room_id: roomId,
      user_id: socket.userId,
      is_typing: isTyping,
      timestamp: new Date().toISOString()
    };

    socket.to(`room:${roomId}`).emit('chat_event', typingData);
  });

  // Read receipt
  socket.on('mark_read', (data) => {
    const { roomId, messageId } = data;
    
    const readData = {
      event: 'message_read',
      chat_room_id: roomId,
      message_id: messageId,
      user_id: socket.userId,
      read_at: new Date().toISOString()
    };

    io.to(`room:${roomId}`).emit('chat_event', readData);

    // Publish to Redis
    if (redisPublisher) {
      redisPublisher.publish(`chat:${roomId}`, JSON.stringify(readData));
    }
  });

  // Get online users in a room
  socket.on('get_online_users', async (roomId) => {
    const sockets = await io.in(`room:${roomId}`).fetchSockets();
    const userIds = [...new Set(sockets.map(s => s.userId))];
    
    socket.emit('online_users', {
      roomId,
      userIds,
      count: userIds.length
    });
  });

  // Disconnect
  socket.on('disconnect', () => {
    console.log(`❌ User ${socket.userId} disconnected: ${socket.id}`);

    // Remove from userSockets
    if (userSockets.has(socket.userId)) {
      userSockets.get(socket.userId).delete(socket.id);
      if (userSockets.get(socket.userId).size === 0) {
        userSockets.delete(socket.userId);
      }
    }

    // Get rooms user was in and notify
    const rooms = socketRooms.get(socket.id);
    if (rooms) {
      rooms.forEach(roomId => {
        io.to(`room:${roomId}`).emit('user_left', {
          roomId,
          userId: socket.userId,
          timestamp: new Date().toISOString()
        });
      });
    }

    socketRooms.delete(socket.id);
  });
});

// Start server
initializeRedis().then(() => {
  server.listen(PORT, () => {
    console.log(`🚀 WebSocket server running on port ${PORT}`);
    console.log(`📡 Listening for connections...`);
  });
});

// Graceful shutdown
process.on('SIGTERM', () => {
  console.log('SIGTERM received, shutting down gracefully...');
  server.close(() => {
    console.log('Server closed');
    process.exit(0);
  });
});
