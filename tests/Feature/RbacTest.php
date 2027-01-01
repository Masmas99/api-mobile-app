<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_view_roles_and_permissions(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/roles')->assertForbidden();
        $this->getJson('/api/roles/superadmin')->assertForbidden();
        $this->getJson('/api/permissions')->assertForbidden();
    }

    public function test_superadmin_can_list_roles_with_resolved_permissions(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $response = $this->getJson('/api/roles')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'superadmin')
            ->assertJsonPath('data.0.label', 'Superadmin')
            ->assertJsonPath('data.1.name', 'user')
            ->assertJsonPath('data.1.permissions', []);

        $allPermissions = array_keys(config('rbac.permissions'));

        $this->assertSame($allPermissions, $response->json('data.0.permissions'));
        $this->assertContains('users.view', $response->json('data.0.permissions'));
        $this->assertContains('roles.view', $response->json('data.0.permissions'));
    }

    public function test_superadmin_can_view_single_role_and_unknown_role_returns_not_found(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->getJson('/api/roles/user')
            ->assertOk()
            ->assertJsonPath('data.name', 'user')
            ->assertJsonPath('data.label', 'User');

        $this->getJson('/api/roles/owner')
            ->assertNotFound()
            ->assertJson(['message' => 'Role tidak ditemukan.']);
    }

    public function test_superadmin_can_list_permissions(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->getJson('/api/permissions')
            ->assertOk()
            ->assertJsonCount(count(config('rbac.permissions')), 'data')
            ->assertJsonFragment([
                'name' => 'users.view',
                'description' => 'Lihat daftar dan detail user',
            ]);
    }

    public function test_login_and_profile_include_permissions(): void
    {
        $superadmin = User::factory()->superadmin()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $regular = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'superadmin')
            ->assertJsonPath('data.user.permissions', array_keys(config('rbac.permissions')));

        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonPath('data.user.permissions', []);

        Sanctum::actingAs($superadmin);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('permissions', array_keys(config('rbac.permissions')));

        Sanctum::actingAs($regular);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('permissions', []);
    }

    public function test_role_permissions_are_configurable_statically(): void
    {
        config()->set('rbac.roles.user.permissions', ['users.view']);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/users')->assertOk();
        $this->postJson('/api/users', [])->assertForbidden();
        $this->getJson('/api/roles')->assertForbidden();
    }
}
