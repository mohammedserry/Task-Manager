<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::create([
            'name'      => 'Demo Company',
            'slug'      => 'demo-company',
            'plan'      => 'pro',
            'is_active' => true,
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Admin User',
            'email'     => 'admin@demo.com',
            'password'  => Hash::make('password'),
        ]);
        $admin->assignRole('admin');

        $member = User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Member User',
            'email'     => 'member@demo.com',
            'password'  => Hash::make('password'),
        ]);
        $member->assignRole('member');

        $workspace = Workspace::create([
            'tenant_id'   => $tenant->id,
            'owner_id'    => $admin->id,
            'name'        => 'Main Workspace',
            'description' => 'Default workspace',
        ]);
        $workspace->members()->attach([$admin->id => ['role' => 'owner'], $member->id => ['role' => 'member']]);

        $project = Project::create([
            'tenant_id'    => $tenant->id,
            'workspace_id' => $workspace->id,
            'owner_id'     => $admin->id,
            'name'         => 'Sample Project',
            'description'  => 'A demo project',
            'status'       => 'active',
        ]);
        $project->members()->attach([$admin->id => ['role' => 'owner'], $member->id => ['role' => 'member']]);

        $statuses = ['todo', 'in_progress', 'review', 'done'];
        foreach ($statuses as $i => $status) {
            Task::create([
                'tenant_id'   => $tenant->id,
                'project_id'  => $project->id,
                'creator_id'  => $admin->id,
                'assignee_id' => $member->id,
                'title'       => "Sample Task {$i}",
                'status'      => $status,
                'priority'    => 'medium',
                'position'    => $i,
            ]);
        }
    }
}
