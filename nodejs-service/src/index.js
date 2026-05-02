require('dotenv').config();
const http = require('http');
const app = require('./app');
const { initSocketServer } = require('./services/socketService');
const logger = require('./utils/logger');

const PORT = process.env.PORT || 3000;

const server = http.createServer(app);

// Initialize Socket.IO
initSocketServer(server);

server.listen(PORT, () => {
  logger.info(`Node.js service running on port ${PORT}`);
});

module.exports = server;
