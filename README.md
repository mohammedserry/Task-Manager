# Task Management API

A multi-tenant task management REST API built with **Laravel 13** and a real-time **Node.js** service using Socket.IO.

---

## What is this?

A SaaS platform where each company (Tenant) gets a fully isolated workspace containing:

- **Workspaces** — top-level containers that group projects
- **Projects** — organized inside workspaces
- **Tasks** — with priorities, statuses, assignments, due dates, and subtasks
- **Comments & Labels** — on tasks
- **Real-time notifications** — instant updates via WebSocket when tasks change
- **Project chat** — live messaging inside each project

---

## Tech Stack

| Service | Technology | Role |
|---------|-----------|------|
| Laravel API | PHP 8.3 + Laravel 13 | REST API, Auth, Business Logic |
| Node.js Service | Node.js 20 + Socket.IO | Real-time WebSocket events |
| MySQL | v8 | Primary database |

---

## Requirements

- PHP 8.3+
- Composer
- MySQL 8+
- Node.js 20+
- npm

---

## Getting Started

### 1. Clone the repository

```bash
git clone https://github.com/YOUR_USERNAME/YOUR_REPO.git
cd YOUR_REPO
```

---

### 2. Setup Laravel API

```bash
cd laravel-api
```

**Install dependencies:**

```bash
composer install
npm install
```

**Copy and configure environment:**

```bash
cp .env.example .env
```

Open `laravel-api/.env` and update the database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=your_password
```

**Generate app key and JWT secret:**

```bash
php artisan key:generate
php artisan jwt:secret
```

**Run migrations and seed demo data:**

```bash
php artisan migrate:fresh --seed
```

**Start the Laravel server:**

```bash
composer run dev
```

The API will be available at `http://localhost:8000`

---

### 3. Setup Node.js Service

Open a new terminal:

```bash
cd nodejs-service
npm install
```

**Copy and configure environment:**

```bash
cp .env.example .env
```

Open `nodejs-service/.env` and set the JWT secret to the **same value** as in `laravel-api/.env`:

```env
PORT=3000
JWT_SECRET=same_value_as_laravel_jwt_secret
ALLOWED_ORIGINS=http://localhost:8000,http://localhost:3001
LOG_LEVEL=info
```

**Start the Node.js service:**

```bash
npm run dev
```

The service will be available at `http://localhost:3000`

---

## Verify Everything is Running

```bash
# Laravel health check
curl http://localhost:8000/up
# expected: OK

# Node.js health check
curl http://localhost:3000/health
# expected: {"status":"ok","service":"nodejs-realtime"}
```

---

## API Documentation (Swagger)

Open your browser and go to:

```
http://localhost:8000/api/documentation
```

### How to use Swagger:

1. Open **Auth → POST /auth/login**
2. Click **Try it out** → **Execute**
   - Demo email: `admin@demo.com`
   - Demo password: `password`
3. Copy the `token` from the response
4. Click **Authorize** (top right)
5. Enter: `Bearer YOUR_TOKEN_HERE` → click **Authorize**
6. Now all endpoints work automatically

---

## Demo Credentials

After running `php artisan migrate:fresh --seed`, these accounts are available:

| Role | Email | Password | Tenant Slug |
|------|-------|----------|-------------|
| Admin | `admin@demo.com` | `password` | `demo-company` |
| Member | `member@demo.com` | `password` | `demo-company` |

---

## API Usage Examples

### Register a new tenant

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "tenant_name": "Acme Corp",
    "name": "John Doe",
    "email": "john@acme.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### Login

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "admin@demo.com", "password": "password"}'
```

### Authenticated requests

Every protected request requires two headers:

```
Authorization: Bearer <token>
X-Tenant: <tenant-slug>
```

### List workspaces

```bash
curl http://localhost:8000/api/workspaces \
  -H "Authorization: Bearer <token>" \
  -H "X-Tenant: demo-company"
```

### Create a project

```bash
curl -X POST http://localhost:8000/api/projects \
  -H "Authorization: Bearer <token>" \
  -H "X-Tenant: demo-company" \
  -H "Content-Type: application/json" \
  -d '{
    "workspace_id": 1,
    "name": "Website Redesign",
    "status": "active"
  }'
```

### Create a task

```bash
curl -X POST http://localhost:8000/api/tasks \
  -H "Authorization: Bearer <token>" \
  -H "X-Tenant: demo-company" \
  -H "Content-Type: application/json" \
  -d '{
    "project_id": 1,
    "title": "Design homepage",
    "priority": "high",
    "status": "todo",
    "assignee_id": 2,
    "due_date": "2026-06-01"
  }'
```

### Filter tasks

```bash
# by status
curl "http://localhost:8000/api/tasks?project_id=1&status=todo" \
  -H "Authorization: Bearer <token>" \
  -H "X-Tenant: demo-company"

# search by title
curl "http://localhost:8000/api/tasks?search=homepage" \
  -H "Authorization: Bearer <token>" \
  -H "X-Tenant: demo-company"
```

### Add a comment

```bash
curl -X POST http://localhost:8000/api/tasks/1/comments \
  -H "Authorization: Bearer <token>" \
  -H "X-Tenant: demo-company" \
  -H "Content-Type: application/json" \
  -d '{"content": "Ready for review."}'
```

---

## Real-time (WebSocket)

Connect using Socket.IO with your JWT token:

```javascript
import { io } from 'socket.io-client';

const socket = io('http://localhost:3000', {
  auth: { token: 'YOUR_JWT_TOKEN' }
});

socket.on('connect', () => {
  // Join a project room to receive its task updates
  socket.emit('join:project', 1);
});

// Listen for task events (triggered when Laravel creates/updates/deletes tasks)
socket.on('task.created', (task) => console.log('New task:', task));
socket.on('task.updated', (task) => console.log('Task updated:', task));
socket.on('task.deleted', (data) => console.log('Task deleted:', data));

// Personal notifications
socket.on('notification', (notif) => console.log(notif.message));

// Project chat
socket.emit('chat:message', { projectId: 1, message: 'Hey team!' });
socket.on('chat:message', (msg) => console.log(`${msg.userId}: ${msg.message}`));
```

---

## API Reference

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/auth/register` | ❌ | Register new tenant + admin |
| POST | `/api/auth/login` | ❌ | Login and get JWT token |
| GET | `/api/auth/me` | ✅ | Get current user |
| POST | `/api/auth/logout` | ✅ | Logout |
| POST | `/api/auth/refresh` | ✅ | Refresh JWT token |
| GET | `/api/workspaces` | ✅ + Tenant | List workspaces |
| POST | `/api/workspaces` | ✅ + Tenant | Create workspace |
| GET/PUT/DELETE | `/api/workspaces/{id}` | ✅ + Tenant | Show / update / delete |
| GET | `/api/projects` | ✅ + Tenant | List projects |
| POST | `/api/projects` | ✅ + Tenant | Create project |
| GET/PUT/DELETE | `/api/projects/{id}` | ✅ + Tenant | Show / update / delete |
| GET | `/api/tasks` | ✅ + Tenant | List tasks (with filters) |
| POST | `/api/tasks` | ✅ + Tenant | Create task |
| GET/PUT/DELETE | `/api/tasks/{id}` | ✅ + Tenant | Show / update / delete |
| GET/POST | `/api/tasks/{id}/comments` | ✅ + Tenant | Task comments |
| PUT/DELETE | `/api/tasks/{task}/comments/{id}` | ✅ + Tenant | Update / delete comment |
| GET/POST | `/api/projects/{id}/labels` | ✅ + Tenant | Project labels |
| DELETE | `/api/projects/{project}/labels/{id}` | ✅ + Tenant | Delete label |

> **✅ + Tenant** means the request needs both `Authorization: Bearer <token>` and `X-Tenant: <slug>` headers.

---

## Roles & Permissions

| Role | Permissions |
|------|-------------|
| `super-admin` | Full access to everything |
| `admin` | Manage users, workspaces, projects, tasks |
| `member` | Create and update tasks, add comments |
| `viewer` | View tasks only |

---

## Project Structure

```
.
├── laravel-api/                        # Laravel REST API
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/        # AuthController, TaskController, ...
│   │   │   └── Middleware/             # ResolveTenant, ForceJsonResponse
│   │   └── Models/                     # Tenant, User, Workspace, Project, Task, ...
│   ├── database/
│   │   ├── migrations/                 # All database tables
│   │   └── seeders/                    # Demo data (roles, tenant, users, tasks)
│   ├── routes/api.php                  # All API routes
│   └── .env.example                    # Environment template
│
├── nodejs-service/                     # Node.js Real-time Service
│   ├── src/
│   │   ├── services/socketService.js   # Socket.IO rooms & events
│   │   ├── routes/internal.js          # Internal API called by Laravel
│   │   ├── routes/notifications.js     # User notifications endpoint
│   │   └── middleware/authMiddleware.js
│   └── .env.example                    # Environment template
│
├── .gitignore
└── README.md
```

---

## Running Tests

```bash
# Laravel
cd laravel-api
php artisan test

# Node.js
cd nodejs-service
npm test
```
