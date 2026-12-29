<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssuePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_update_another_students_issue(): void
    {
        $student = User::factory()->create();
        $anotherStudent = User::factory()->create();

        $issue = Issue::factory()->submitted()->create([
            'reporter_id' => $anotherStudent->id,
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}",
            ['title' => 'Unauthorised update']
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('issues', [
            'id' => $issue->id,
            'title' => 'Unauthorised update',
        ]);
    }

    public function test_staff_cannot_update_status_of_unassigned_issue(): void
    {
        $staff = User::factory()->staff()->create();

        $issue = Issue::factory()->submitted()->create();

        $token = $staff->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}/status",
            ['status' => 'in_progress']
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
            'status' => 'submitted',
        ]);
    }

    public function test_assigned_staff_can_update_issue_status(): void
    {
        $staff = User::factory()->staff()->create();

        $issue = Issue::factory()->submitted()->create([
            'assigned_to' => $staff->id,
        ]);

        $token = $staff->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}/status",
            [
                'status' => 'in_progress',
                'note' => 'Maintenance work has started.',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_student_cannot_assign_an_issue(): void
    {
        $student = User::factory()->create();
        $staff = User::factory()->staff()->create();

        $issue = Issue::factory()->submitted()->create();

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}/assign",
            ['assigned_to' => $staff->id]
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
            'assigned_to' => null,
        ]);
    }

    public function test_admin_can_assign_issue_to_active_staff(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $department = Department::factory()->create();

        $issue = Issue::factory()->submitted()->create();

        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}/assign",
            [
                'assigned_to' => $staff->id,
                'department_id' => $department->id,
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.status', 'assigned');

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
            'assigned_to' => $staff->id,
            'department_id' => $department->id,
            'status' => 'assigned',
        ]);
    }

    public function test_admin_cannot_assign_issue_to_inactive_staff(): void
    {
        $admin = User::factory()->admin()->create();

        $inactiveStaff = User::factory()->staff()->pending()->create();

        $issue = Issue::factory()->submitted()->create();

        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}/assign",
            ['assigned_to' => $inactiveStaff->id]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['assigned_to']);

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
            'assigned_to' => null,
        ]);
    }

    public function test_student_cannot_delete_an_issue(): void
    {
        $student = User::factory()->create();

        $issue = Issue::factory()->create([
            'reporter_id' => $student->id,
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->deleteJson("/api/v1/issues/{$issue->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
        ]);
    }

    public function test_admin_can_soft_delete_an_issue(): void
    {
        $admin = User::factory()->admin()->create();

        $issue = Issue::factory()->create();

        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->deleteJson("/api/v1/issues/{$issue->id}");

        $response->assertNoContent();

        $this->assertSoftDeleted('issues', [
            'id' => $issue->id,
        ]);
    }
}
