<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_users_and_filter_by_status(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(2)->pending()->create();
        User::factory()->count(3)->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->getJson('/api/v1/users?status=pending')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'pending');
    }

    public function test_admin_can_approve_a_pending_account(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/users/{$pending->id}", ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('users', ['id' => $pending->id, 'status' => 'active']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'user.updated']);
    }

    public function test_admin_can_make_a_student_staff(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/users/{$student->id}", ['role' => 'staff'])
            ->assertOk()
            ->assertJsonPath('data.role', 'staff');
    }

    public function test_disabling_a_user_logs_them_out_everywhere(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $student->createToken('phone');
        $student->createToken('laptop');

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/users/{$student->id}", ['status' => 'disabled'])
            ->assertOk();

        $this->assertSame(0, $student->tokens()->count());
    }

    public function test_admin_cannot_disable_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/users/{$admin->id}", ['status' => 'disabled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'active']);
    }

    public function test_role_must_be_a_valid_value(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/users/{$student->id}", ['role' => 'superadmin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_student_cannot_list_users(): void
    {
        $student = User::factory()->create();

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->getJson('/api/v1/users')
            ->assertForbidden();
    }

    public function test_student_cannot_make_themselves_admin(): void
    {
        $student = User::factory()->create();

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/users/{$student->id}", ['role' => 'admin'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $student->id, 'role' => 'student']);
    }
}
