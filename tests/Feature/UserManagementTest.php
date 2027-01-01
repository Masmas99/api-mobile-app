<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_users_endpoints(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->postJson('/api/users', [])->assertUnauthorized();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_regular_user_can_access_own_profile_but_cannot_manage_users(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('role', UserRole::User->value);

        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', [])->assertForbidden();
        $this->getJson("/api/users/{$target->id}")->assertForbidden();
        $this->patchJson("/api/users/{$target->id}", ['name' => 'Blocked'])->assertForbidden();
        $this->deleteJson("/api/users/{$target->id}")->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => $target->name]);
    }

    public function test_superadmin_can_list_users(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        User::factory(3)->create();
        Sanctum::actingAs($superadmin);

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'email', 'role']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);
    }

    public function test_superadmin_can_view_a_user(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $target = User::factory()->create();
        Sanctum::actingAs($superadmin);

        $this->getJson("/api/users/{$target->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.email', $target->email)
            ->assertJsonPath('data.role', UserRole::User->value);
    }

    public function test_superadmin_can_create_a_regular_user_by_default(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->postJson('/api/users', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'New User')
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.role', UserRole::User->value);

        $created = User::query()->where('email', 'new@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('password123', $created->password));
        $this->assertSame(UserRole::User, $created->role);
    }

    public function test_superadmin_can_create_another_superadmin(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->postJson('/api/users', [
            'name' => 'Second Admin',
            'email' => 'admin2@example.com',
            'role' => 'superadmin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.role', UserRole::Superadmin->value);

        $this->assertDatabaseHas('users', [
            'email' => 'admin2@example.com',
            'role' => UserRole::Superadmin->value,
        ]);
    }

    public function test_create_user_validates_input_including_role(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        User::factory()->create(['email' => 'existing@example.com']);

        $this->postJson('/api/users', [
            'name' => '',
            'email' => 'existing@example.com',
            'role' => 'owner',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'role', 'password']);
    }

    public function test_superadmin_can_update_a_user_and_change_role(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        $target = User::factory()->create(['email' => 'old@example.com']);

        $this->patchJson("/api/users/{$target->id}", [
            'name' => 'Updated Name',
            'email' => 'old@example.com',
            'role' => 'superadmin',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.email', 'old@example.com')
            ->assertJsonPath('data.role', UserRole::Superadmin->value);

        $target->refresh();
        $this->assertSame('Updated Name', $target->name);
        $this->assertSame(UserRole::Superadmin, $target->role);
    }

    public function test_update_user_validates_unique_email_and_role(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        User::factory()->create(['email' => 'taken@example.com']);
        $target = User::factory()->create();

        $this->patchJson("/api/users/{$target->id}", [
            'email' => 'taken@example.com',
            'role' => 'owner',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'role']);
    }

    public function test_superadmin_can_delete_another_user(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        $target = User::factory()->create();

        $this->deleteJson("/api/users/{$target->id}")->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_user_cannot_delete_own_account(): void
    {
        $user = User::factory()->superadmin()->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/users/{$user->id}")
            ->assertUnprocessable()
            ->assertJson(['message' => 'Tidak dapat menghapus akun sendiri.']);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
