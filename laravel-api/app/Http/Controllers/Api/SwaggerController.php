<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Task Management API',
    description: "Multi-tenant Task Management SaaS REST API.\n\n## Quick Start\n1. **Register** or **Login** to get a JWT token\n2. Click **Authorize** and enter: `Bearer {your_token}`\n3. Use `X-Tenant: demo-company` header for all tenant-scoped endpoints\n\n## Demo Credentials\n- Email: `admin@demo.com` | Password: `password`\n- Tenant slug: `demo-company`",
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Enter your JWT token. Example: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...',
)]
#[OA\Server(
    url: 'http://localhost:8000/api',
    description: 'Local development server',
)]
#[OA\Tag(name: 'Auth', description: 'Authentication — register, login, logout, refresh token')]
#[OA\Tag(name: 'Workspaces', description: 'Workspace management — requires X-Tenant header')]
#[OA\Tag(name: 'Projects', description: 'Project management — requires X-Tenant header')]
#[OA\Tag(name: 'Tasks', description: 'Task management — requires X-Tenant header')]
#[OA\Tag(name: 'Comments', description: 'Task comments — requires X-Tenant header')]
#[OA\Tag(name: 'Labels', description: 'Project labels — requires X-Tenant header')]
class SwaggerController
{

    // ── AUTH ──────────────────────────────────────────────────────────────

    #[OA\Post(
        path: '/auth/register',
        summary: 'Register a new tenant and admin user',
        description: 'Creates a new tenant organization and an admin user. Returns a JWT token ready to use.',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['tenant_name', 'name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'tenant_name', type: 'string', example: 'My Company'),
                    new OA\Property(property: 'name', type: 'string', example: 'Jane Smith'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@mycompany.com'),
                    new OA\Property(property: 'password', type: 'string', minLength: 8, example: 'password123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', example: 'password123'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Registration successful — returns JWT token',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
                        new OA\Property(property: 'user', type: 'object', properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'name', type: 'string', example: 'Jane Smith'),
                            new OA\Property(property: 'email', type: 'string', example: 'jane@mycompany.com'),
                        ]),
                        new OA\Property(property: 'tenant', type: 'object', properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'name', type: 'string', example: 'My Company'),
                            new OA\Property(property: 'slug', type: 'string', example: 'my-company-AbCdEf'),
                        ]),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function register(): void {}

    #[OA\Post(
        path: '/auth/login',
        summary: 'Login and get JWT token',
        description: 'Use demo credentials: email=`admin@demo.com`, password=`password`',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@demo.com'),
                    new OA\Property(property: 'password', type: 'string', example: 'password'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login successful — copy the token and use it in Authorize',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
                        new OA\Property(property: 'token_type', type: 'string', example: 'bearer'),
                        new OA\Property(property: 'expires_in', type: 'integer', example: 3600),
                        new OA\Property(property: 'user', type: 'object', properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'name', type: 'string', example: 'Admin User'),
                            new OA\Property(property: 'email', type: 'string', example: 'admin@demo.com'),
                            new OA\Property(property: 'tenant', type: 'object', properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'slug', type: 'string', example: 'demo-company'),
                            ]),
                        ]),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Invalid credentials'),
        ]
    )]
    public function login(): void {}

    #[OA\Get(
        path: '/auth/me',
        summary: 'Get authenticated user info',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        parameters: [
            new OA\Parameter(
                name: 'Authorization',
                in: 'header',
                required: true,
                description: 'Bearer token from login response',
                schema: new OA\Schema(type: 'string'),
                example: 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Current user with tenant and roles'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function me(): void {}

    #[OA\Post(
        path: '/auth/logout',
        summary: 'Logout and invalidate token',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        parameters: [
            new OA\Parameter(
                name: 'Authorization',
                in: 'header',
                required: true,
                description: 'Bearer token from login response',
                schema: new OA\Schema(type: 'string'),
                example: 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Logged out successfully'),
        ]
    )]
    public function logout(): void {}

    #[OA\Post(
        path: '/auth/refresh',
        summary: 'Refresh JWT token',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        parameters: [
            new OA\Parameter(
                name: 'Authorization',
                in: 'header',
                required: true,
                description: 'Bearer token from login response',
                schema: new OA\Schema(type: 'string'),
                example: 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'New token returned'),
        ]
    )]
    public function refresh(): void {}


    // ── WORKSPACES ────────────────────────────────────────────────────────

    #[OA\Get(
        path: '/workspaces',
        summary: 'List workspaces for the current tenant',
        description: 'Returns all workspaces the authenticated user belongs to. Use `X-Tenant: demo-company`.',
        security: [['bearerAuth' => []]],
        tags: ['Workspaces'],
        parameters: [
            new OA\Parameter(
                name: 'X-Tenant',
                in: 'header',
                required: true,
                description: 'Tenant slug from your tenant record',
                schema: new OA\Schema(type: 'string'),
                example: 'demo-company'
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of workspaces',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'name', type: 'string', example: 'Main Workspace'),
                            new OA\Property(property: 'description', type: 'string', example: 'Default workspace'),
                            new OA\Property(property: 'projects_count', type: 'integer', example: 1),
                        ]
                    )
                )
            ),
            new OA\Response(response: 400, description: 'Tenant identifier required'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Tenant not found'),
        ]
    )]
    public function listWorkspaces(): void {}

    #[OA\Post(
        path: '/workspaces',
        summary: 'Create a new workspace',
        security: [['bearerAuth' => []]],
        tags: ['Workspaces'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Engineering'),
                    new OA\Property(property: 'description', type: 'string', example: 'Engineering team workspace'),
                    new OA\Property(property: 'color', type: 'string', example: '#6366f1'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Workspace created'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function createWorkspace(): void {}

    #[OA\Get(
        path: '/workspaces/{id}',
        summary: 'Get a single workspace with projects',
        security: [['bearerAuth' => []]],
        tags: ['Workspaces'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Workspace details with members and projects'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function showWorkspace(): void {}

    #[OA\Put(
        path: '/workspaces/{id}',
        summary: 'Update a workspace',
        security: [['bearerAuth' => []]],
        tags: ['Workspaces'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Engineering Team'),
                    new OA\Property(property: 'description', type: 'string', example: 'Updated description'),
                    new OA\Property(property: 'color', type: 'string', example: '#10b981'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Workspace updated'),
            new OA\Response(response: 403, description: 'Insufficient permissions'),
        ]
    )]
    public function updateWorkspace(): void {}

    #[OA\Delete(
        path: '/workspaces/{id}',
        summary: 'Delete a workspace',
        security: [['bearerAuth' => []]],
        tags: ['Workspaces'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Workspace deleted'),
            new OA\Response(response: 403, description: 'Insufficient permissions'),
        ]
    )]
    public function deleteWorkspace(): void {}


    // ── PROJECTS ──────────────────────────────────────────────────────────

    #[OA\Get(
        path: '/projects',
        summary: 'List projects with optional filters',
        description: 'Returns paginated projects for the tenant. Filter by workspace or status.',
        security: [['bearerAuth' => []]],
        tags: ['Projects'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'workspace_id', in: 'query', description: 'Filter by workspace', schema: new OA\Schema(type: 'integer'), example: 1),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['active', 'archived', 'completed'])),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 15), example: 15),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated project list'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function listProjects(): void {}

    #[OA\Post(
        path: '/projects',
        summary: 'Create a new project',
        security: [['bearerAuth' => []]],
        tags: ['Projects'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['workspace_id', 'name'],
                properties: [
                    new OA\Property(property: 'workspace_id', type: 'integer', example: 1),
                    new OA\Property(property: 'name', type: 'string', example: 'Website Redesign'),
                    new OA\Property(property: 'description', type: 'string', example: 'Redesign the company website'),
                    new OA\Property(property: 'status', type: 'string', enum: ['active', 'archived', 'completed'], example: 'active'),
                    new OA\Property(property: 'color', type: 'string', example: '#6366f1'),
                    new OA\Property(property: 'start_date', type: 'string', format: 'date', example: '2026-01-01'),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date', example: '2026-12-31'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Project created'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function createProject(): void {}

    #[OA\Get(
        path: '/projects/{id}',
        summary: 'Get a single project with full details',
        security: [['bearerAuth' => []]],
        tags: ['Projects'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Project with owner, workspace, members, labels'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function showProject(): void {}

    #[OA\Put(
        path: '/projects/{id}',
        summary: 'Update a project',
        security: [['bearerAuth' => []]],
        tags: ['Projects'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Website Redesign v2'),
                    new OA\Property(property: 'description', type: 'string', example: 'Updated description'),
                    new OA\Property(property: 'status', type: 'string', enum: ['active', 'archived', 'completed'], example: 'active'),
                    new OA\Property(property: 'color', type: 'string', example: '#10b981'),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date', example: '2026-12-31'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Project updated'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function updateProject(): void {}

    #[OA\Delete(
        path: '/projects/{id}',
        summary: 'Delete a project',
        security: [['bearerAuth' => []]],
        tags: ['Projects'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Project deleted'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function deleteProject(): void {}


    // ── TASKS ─────────────────────────────────────────────────────────────

    #[OA\Get(
        path: '/tasks',
        summary: 'List tasks with filtering and pagination',
        description: 'Returns paginated tasks. Filter by project, status, priority, assignee, date range, or search by title.',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'project_id', in: 'query', description: 'Filter by project', schema: new OA\Schema(type: 'integer'), example: 1),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['todo', 'in_progress', 'review', 'done'])),
            new OA\Parameter(name: 'priority', in: 'query', schema: new OA\Schema(type: 'string', enum: ['low', 'medium', 'high', 'urgent'])),
            new OA\Parameter(name: 'assignee_id', in: 'query', schema: new OA\Schema(type: 'integer'), example: 2),
            new OA\Parameter(name: 'search', in: 'query', description: 'Search in task title', schema: new OA\Schema(type: 'string'), example: 'Sample'),
            new OA\Parameter(name: 'due_date_from', in: 'query', schema: new OA\Schema(type: 'string', format: 'date'), example: '2026-01-01'),
            new OA\Parameter(name: 'due_date_to', in: 'query', schema: new OA\Schema(type: 'string', format: 'date'), example: '2026-12-31'),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 20), example: 20),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated task list with assignee, creator, labels'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function listTasks(): void {}

    #[OA\Post(
        path: '/tasks',
        summary: 'Create a new task',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['project_id', 'title'],
                properties: [
                    new OA\Property(property: 'project_id', type: 'integer', example: 1),
                    new OA\Property(property: 'title', type: 'string', example: 'Design homepage mockup'),
                    new OA\Property(property: 'description', type: 'string', example: 'Create wireframes and high-fidelity mockups'),
                    new OA\Property(property: 'status', type: 'string', enum: ['todo', 'in_progress', 'review', 'done'], example: 'todo'),
                    new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high', 'urgent'], example: 'high'),
                    new OA\Property(property: 'assignee_id', type: 'integer', example: 2),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date', example: '2026-06-30'),
                    new OA\Property(property: 'estimated_hours', type: 'integer', example: 8),
                    new OA\Property(property: 'label_ids', type: 'array', items: new OA\Items(type: 'integer'), example: []),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Task created with assignee, creator, labels'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function createTask(): void {}

    #[OA\Get(
        path: '/tasks/{id}',
        summary: 'Get a single task with full details',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Task with assignee, creator, labels, comments, subtasks, project'),
            new OA\Response(response: 403, description: 'Access denied'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function showTask(): void {}

    #[OA\Put(
        path: '/tasks/{id}',
        summary: 'Update a task',
        description: 'Update any task field. Setting status to `done` automatically sets `completed_at`.',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Updated task title'),
                    new OA\Property(property: 'description', type: 'string', example: 'Updated description'),
                    new OA\Property(property: 'status', type: 'string', enum: ['todo', 'in_progress', 'review', 'done'], example: 'in_progress'),
                    new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high', 'urgent'], example: 'medium'),
                    new OA\Property(property: 'assignee_id', type: 'integer', example: 2),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date', example: '2026-07-15'),
                    new OA\Property(property: 'estimated_hours', type: 'integer', example: 10),
                    new OA\Property(property: 'actual_hours', type: 'integer', example: 8),
                    new OA\Property(property: 'label_ids', type: 'array', items: new OA\Items(type: 'integer'), example: []),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Task updated'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function updateTask(): void {}

    #[OA\Delete(
        path: '/tasks/{id}',
        summary: 'Delete a task (soft delete)',
        security: [['bearerAuth' => []]],
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Task deleted'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function deleteTask(): void {}


    // ── COMMENTS ──────────────────────────────────────────────────────────

    #[OA\Get(
        path: '/tasks/{task}/comments',
        summary: 'List comments for a task',
        security: [['bearerAuth' => []]],
        tags: ['Comments'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'task', in: 'path', required: true, description: 'Task ID', schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated comments with user info'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function listComments(): void {}

    #[OA\Post(
        path: '/tasks/{task}/comments',
        summary: 'Add a comment to a task',
        security: [['bearerAuth' => []]],
        tags: ['Comments'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'task', in: 'path', required: true, description: 'Task ID', schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['content'],
                properties: [
                    new OA\Property(property: 'content', type: 'string', example: 'Looks good! Ready for review.'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Comment created'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function createComment(): void {}

    #[OA\Put(
        path: '/tasks/{task}/comments/{comment}',
        summary: 'Update a comment (only by comment author)',
        security: [['bearerAuth' => []]],
        tags: ['Comments'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'task', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
            new OA\Parameter(name: 'comment', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['content'],
                properties: [
                    new OA\Property(property: 'content', type: 'string', example: 'Updated comment text.'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Comment updated'),
            new OA\Response(response: 403, description: 'Not the comment author'),
        ]
    )]
    public function updateComment(): void {}

    #[OA\Delete(
        path: '/tasks/{task}/comments/{comment}',
        summary: 'Delete a comment (only by comment author)',
        security: [['bearerAuth' => []]],
        tags: ['Comments'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'task', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
            new OA\Parameter(name: 'comment', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Comment deleted'),
            new OA\Response(response: 403, description: 'Not the comment author'),
        ]
    )]
    public function deleteComment(): void {}

    // ── LABELS ────────────────────────────────────────────────────────────

    #[OA\Get(
        path: '/projects/{project}/labels',
        summary: 'List labels for a project',
        security: [['bearerAuth' => []]],
        tags: ['Labels'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'project', in: 'path', required: true, description: 'Project ID', schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of labels'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function listLabels(): void {}

    #[OA\Post(
        path: '/projects/{project}/labels',
        summary: 'Create a label for a project',
        security: [['bearerAuth' => []]],
        tags: ['Labels'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'project', in: 'path', required: true, description: 'Project ID', schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Bug'),
                    new OA\Property(property: 'color', type: 'string', example: '#ef4444'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Label created'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function createLabel(): void {}

    #[OA\Delete(
        path: '/projects/{project}/labels/{label}',
        summary: 'Delete a label from a project',
        security: [['bearerAuth' => []]],
        tags: ['Labels'],
        parameters: [
            new OA\Parameter(name: 'token', in: 'query', required: false, description: 'JWT token (alternative to Authorization header)', schema: new OA\Schema(type: 'string'), example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'),
            new OA\Parameter(name: 'X-Tenant', in: 'header', required: true, schema: new OA\Schema(type: 'string'), example: 'demo-company'),
            new OA\Parameter(name: 'project', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
            new OA\Parameter(name: 'label', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Label deleted'),
            new OA\Response(response: 403, description: 'Access denied'),
        ]
    )]
    public function deleteLabel(): void {}
}
