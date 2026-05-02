<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private Project $project;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->tenant = Tenant::create(['name' => 'Test Co', 'slug' => 'test-co', 'plan' => 'free']);

        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Test User',
            'email'     => 'user@test.com',
            'password'  => bcrypt('password'),
        ]);
        $this->user->assignRole('admin');

        $workspace = Workspace::create([
            'tenant_id' => $this->tenant->id,
            'owner_id'  => $this->user->id,
            'name'      => 'WS',
        ]);

        $this->project = Project::create([
            'tenant_id'    => $this->tenant->id,
            'workspace_id' => $workspace->id,
            'owner_id'     => $this->user->id,
            'name'         => 'Test Project',
        ]);

        $this->token = auth('api')->login($this->user);
    }

    private function headers(): array
    {
        return [
            'Authorization' => "Bearer {$this->token}",
            'X-Tenant'      => $this->tenant->slug,
        ];
    }

    public function test_can_list_tasks(): void
    {
        Task::create([
            'tenant_id'  => $this->tenant->id,
            'project_id' => $this->project->id,
            'creator_id' => $this->user->id,
            'title'      => 'Test Task',
            'status'     => 'todo',
            'priority'   => 'medium',
        ]);

        $this->withHeaders($this->headers())
            ->getJson("/api/tasks?project_id={$this->project->id}")
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'total', 'per_page']);
    }

    public function test_can_create_task(): void
    {
        $response = $this->withHeaders($this->headers())
            ->postJson('/api/tasks', [
                'project_id' => $this->project->id,
                'title'      => 'New Task',
                'priority'   => 'high',
                'status'     => 'todo',
            ]);

        $response->assertStatus(201)->assertJsonFragment(['title' => 'New Task']);
        $this->assertDatabaseHas('tasks', ['title' => 'New Task', 'tenant_id' => $this->tenant->id]);
    }

    public function test_can_update_task(): void
    {
        $task = Task::create([
            'tenant_id'  => $this->tenant->id,
            'project_id' => $this->project->id,
            'creator_id' => $this->user->id,
            'title'      => 'Old Title',
            'status'     => 'todo',
            'priority'   => 'low',
        ]);

        $this->withHeaders($this->headers())
            ->putJson("/api/tasks/{$task->id}", ['title' => 'Updated Title', 'status' => 'done'])
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Updated Title']);
    }

    public function test_cannot_access_other_tenant_task(): void
    {
        $otherTenant = Tenant::create(['name' => 'Other', 'slug' => 'other-co', 'plan' => 'free']);
        $otherUser   = User::create([
            'tenant_id' => $otherTenant->id,
            'name'      => 'Other',
            'email'     => 'other@test.com',
            'password'  => bcrypt('password'),
        ]);
        $otherWorkspace = Workspace::create([
            'tenant_id' => $otherTenant->id,
            'owner_id'  => $otherUser->id,
            'name'      => 'OWS',
        ]);
        $otherProject = Project::create([
            'tenant_id'    => $otherTenant->id,
            'workspace_id' => $otherWorkspace->id,
            'owner_id'     => $otherUser->id,
            'name'         => 'Other Project',
        ]);
        $otherTask = Task::create([
            'tenant_id'  => $otherTenant->id,
            'project_id' => $otherProject->id,
            'creator_id' => $otherUser->id,
            'title'      => 'Other Task',
            'status'     => 'todo',
            'priority'   => 'low',
        ]);

        $this->withHeaders($this->headers())
            ->getJson("/api/tasks/{$otherTask->id}")
            ->assertStatus(403);
    }

    public function test_task_filtering_by_status(): void
    {
        Task::create(['tenant_id' => $this->tenant->id, 'project_id' => $this->project->id, 'creator_id' => $this->user->id, 'title' => 'Todo Task', 'status' => 'todo', 'priority' => 'low']);
        Task::create(['tenant_id' => $this->tenant->id, 'project_id' => $this->project->id, 'creator_id' => $this->user->id, 'title' => 'Done Task', 'status' => 'done', 'priority' => 'low']);

        $response = $this->withHeaders($this->headers())
            ->getJson("/api/tasks?project_id={$this->project->id}&status=todo");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('todo', $data[0]['status']);
    }
}
