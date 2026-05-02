const { Server } = require('socket.io');
const jwt = require('jsonwebtoken');
const logger = require('../utils/logger');

let io;

// Map: userId -> Set of socket IDs
const userSockets = new Map();

function initSocketServer(httpServer) {
  io = new Server(httpServer, {
    cors: {
      origin: (process.env.ALLOWED_ORIGINS || '').split(','),
      credentials: true,
    },
    pingTimeout: 60000,
  });

  // JWT auth middleware for Socket.IO
  io.use((socket, next) => {
    const token = socket.handshake.auth?.token || socket.handshake.query?.token;

    if (!token) {
      return next(new Error('Authentication required'));
    }

    try {
      const decoded = jwt.verify(token, process.env.JWT_SECRET);
      socket.user = decoded;
      next();
    } catch {
      next(new Error('Invalid token'));
    }
  });

  io.on('connection', (socket) => {
    const userId = String(socket.user.sub);
    const tenantId = String(socket.user.tenant_id);

    logger.info('Client connected', { userId, socketId: socket.id });

    // Track user sockets
    if (!userSockets.has(userId)) userSockets.set(userId, new Set());
    userSockets.get(userId).add(socket.id);

    // Join tenant room and personal room
    socket.join(`tenant:${tenantId}`);
    socket.join(`user:${userId}`);

    // Join project room
    socket.on('join:project', (projectId) => {
      socket.join(`project:${projectId}`);
      logger.info('Joined project room', { userId, projectId });
    });

    socket.on('leave:project', (projectId) => {
      socket.leave(`project:${projectId}`);
    });

    // Chat message within a project
    socket.on('chat:message', (data) => {
      const { projectId, message } = data;
      if (!projectId || !message) return;

      const payload = {
        userId,
        message: String(message).substring(0, 2000), // sanitize length
        timestamp: new Date().toISOString(),
      };

      io.to(`project:${projectId}`).emit('chat:message', payload);
    });

    socket.on('disconnect', () => {
      userSockets.get(userId)?.delete(socket.id);
      if (userSockets.get(userId)?.size === 0) userSockets.delete(userId);
      logger.info('Client disconnected', { userId, socketId: socket.id });
    });
  });

  logger.info('Socket.IO server initialized');
  return io;
}

/**
 * Emit an event to a specific user across all their sockets.
 */
function emitToUser(userId, event, data) {
  if (!io) return;
  io.to(`user:${userId}`).emit(event, data);
}

/**
 * Emit an event to all users in a tenant.
 */
function emitToTenant(tenantId, event, data) {
  if (!io) return;
  io.to(`tenant:${tenantId}`).emit(event, data);
}

/**
 * Emit an event to all users in a project room.
 */
function emitToProject(projectId, event, data) {
  if (!io) return;
  io.to(`project:${projectId}`).emit(event, data);
}

function getIO() {
  return io;
}

module.exports = { initSocketServer, emitToUser, emitToTenant, emitToProject, getIO };
