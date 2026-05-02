const express = require('express');
const { authMiddleware } = require('../middleware/authMiddleware');

const router = express.Router();

router.use(authMiddleware);

// Placeholder: in production, fetch from a DB/cache
router.get('/', (req, res) => {
  res.json({
    userId: req.user.sub,
    notifications: [],
    message: 'Real-time notifications delivered via WebSocket',
  });
});

module.exports = router;
