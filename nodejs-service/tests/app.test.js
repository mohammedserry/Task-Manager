const request = require('supertest');
const app = require('../src/app');

describe('Health check', () => {
  it('GET /health returns ok', async () => {
    const res = await request(app).get('/health');
    expect(res.status).toBe(200);
    expect(res.body.status).toBe('ok');
  });
});

describe('Internal events endpoint', () => {
  it('rejects without internal secret', async () => {
    const res = await request(app).post('/internal/events').send({ event: 'task.created', data: {} });
    expect(res.status).toBe(403);
  });

  it('rejects with missing event/data', async () => {
    process.env.INTERNAL_SECRET = 'test-secret';
    const res = await request(app)
      .post('/internal/events')
      .set('x-internal-secret', 'test-secret')
      .send({});
    expect(res.status).toBe(400);
  });
});

describe('Notifications endpoint', () => {
  it('rejects unauthenticated requests', async () => {
    const res = await request(app).get('/api/notifications');
    expect(res.status).toBe(401);
  });
});
