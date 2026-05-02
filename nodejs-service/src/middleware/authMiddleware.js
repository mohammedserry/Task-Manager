const jwt = require('jsonwebtoken');

/**
 * Verify JWT from Authorization header.
 * The JWT is issued by Laravel using the same secret.
 */
function authMiddleware(req, res, next) {
  const authHeader = req.headers.authorization;

  if (!authHeader || !authHeader.startsWith('Bearer ')) {
    return res.status(401).json({ message: 'Unauthorized' });
  }

  const token = authHeader.split(' ')[1];

  try {
    const decoded = jwt.verify(token, process.env.JWT_SECRET);
    req.user = decoded;
    next();
  } catch {
    return res.status(401).json({ message: 'Invalid or expired token' });
  }
}

/**
 * Internal service auth — validates a shared secret header.
 */
function internalAuthMiddleware(req, res, next) {
  const secret = req.headers['x-internal-secret'];
  if (secret !== process.env.INTERNAL_SECRET) {
    return res.status(403).json({ message: 'Forbidden' });
  }
  next();
}

module.exports = { authMiddleware, internalAuthMiddleware };
