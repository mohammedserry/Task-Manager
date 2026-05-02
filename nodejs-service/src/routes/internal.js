/**
 * Internal routes — called by Laravel API to push events into the Node service.
 * Protected by a shared internal secret.
 */
const express = require('express');
const { internalAuthMiddleware } = require('../middleware/authMiddleware');
const { emitToProject, emitToUser } = require('../services/socketService');
const logger = require('../utils/logger');

const router = express.Router();

router.use(internalAuthMiddleware);

router.post('/events', async (req, res) => {
  const { event, data } = req.body;

  if (!event || !data) {
    return res.status(400).json({ message: 'event and data are required' });
  }

  logger.info('Internal event received', { event });

  // Broadcast via Socket.IO
  if (data.project_id) {
    emitToProject(String(data.project_id), event, data);
  }
  if (data.assignee_id) {
    emitToUser(String(data.assignee_id), 'notification', {
      type: event,
      message: getNotificationMessage(event, data),
      data,
    });
  }

  res.json({ ok: true });
});

function getNotificationMessage(event, data) {
  switch (event) {
    case 'task.created':
      return `You have been assigned a new task: ${data.title}`;
    case 'task.updated':
      return `Task updated: ${data.title}`;
    case 'task.deleted':
      return `A task you were assigned to has been deleted`;
    default:
      return 'You have a new notification';
  }
}

module.exports = router;
