<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_register_with_tenant(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'tenant_name'           => 'Test Company',
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['token', 'user', 'tenant']);

        $this->assertDatabaseHas('tenants', ['name' => 'Test Company']);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_user_can_login(): void
    {
        $tenant = Tenant::create(['name' => 'T', 'slug' => 'test-t', 'plan' => 'free']);
        $user   = User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Test',
            'email'     => 'login@test.com',
            'password'  => bcrypt('password'),
        ]);
        $user->assignRole('member');

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'login@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)->assertJsonStructure(['token', 'user']);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email'    => 'nobody@test.com',
            'password' => 'wrong',
        ]);

        $response->assertStatus(401);
    }

    public function test_me_returns_authenticated_user(): void
    {
        $tenant = Tenant::create(['name' => 'T2', 'slug' => 'test-t2', 'plan' => 'free']);
        $user   = User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Me User',
            'email'     => 'me@test.com',
            'password'  => bcrypt('password'),
        ]);
        $user->assignRole('member');

        $token = auth('api')->login($user);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonFragment(['email' => 'me@test.com']);
    }
}
