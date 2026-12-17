<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_create_an_issue_successfully(): void
    {
        $student = User::factory()->create();
        $category = Category::factory()->create();

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/issues', [
            'title' => 'Broken classroom fan',
            'description' => 'The ceiling fan is not working.',
            'category_id' => $category->id,
            'priority' => 'high',
            'location_building' => 'Block A',
            'location_floor' => '2',
            'location_room' => 'A-205',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Broken classroom fan')
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.priority', 'high');

        $this->assertDatabaseHas('issues', [
            'title' => 'Broken classroom fan',
            'reporter_id' => $student->id,
            'status' => 'submitted',
        ]);
    }

    public function test_issue_reporter_is_set_from_the_authenticated_user(): void
    {
        $student = User::factory()->create();
        $anotherUser = User::factory()->create();
        $category = Category::factory()->create();

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/issues', [
            'title' => 'Damaged classroom chair',
            'description' => 'One chair is damaged.',
            'category_id' => $category->id,
            'location_building' => 'Block B',
            'reporter_id' => $anotherUser->id,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('issues', [
            'title' => 'Damaged classroom chair',
            'reporter_id' => $student->id,
        ]);

        $this->assertDatabaseMissing('issues', [
            'title' => 'Damaged classroom chair',
            'reporter_id' => $anotherUser->id,
        ]);
    }

    public function test_issue_uses_category_default_priority_when_priority_is_not_provided(): void
    {
        $student = User::factory()->create();

        $category = Category::factory()->create([
            'default_priority' => 'high',
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/issues', [
            'title' => 'Electrical problem',
            'description' => 'The classroom lights are not working.',
            'category_id' => $category->id,
            'location_building' => 'Block C',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.priority', 'high');

        $this->assertDatabaseHas('issues', [
            'title' => 'Electrical problem',
            'priority' => 'high',
        ]);
    }

    public function test_issue_creation_rejects_invalid_data(): void
    {
        $student = User::factory()->create();

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/issues', [
            'description' => 'This report has missing required fields.',
            'category_id' => 99999,
            'priority' => 'urgent',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title',
                'category_id',
                'priority',
                'location_building',
            ]);
    }

    public function test_authenticated_user_can_view_the_issue_list(): void
    {
        $student = User::factory()->create();

        Issue::factory()->submitted()->create([
            'reporter_id' => $student->id,
            'title' => 'Wi-Fi connection problem',
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/issues');

        $response->assertOk()
            ->assertJsonFragment([
                'title' => 'Wi-Fi connection problem',
            ]);
    }

    public function test_authenticated_user_can_view_an_issue(): void
    {
        $student = User::factory()->create();

        $issue = Issue::factory()->submitted()->create([
            'reporter_id' => $student->id,
            'title' => 'Broken water tap',
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson("/api/v1/issues/{$issue->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $issue->id)
            ->assertJsonPath('data.title', 'Broken water tap');
    }

    public function test_student_can_update_their_own_open_issue(): void
    {
        $student = User::factory()->create();

        $issue = Issue::factory()->submitted()->create([
            'reporter_id' => $student->id,
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}",
            [
                'title' => 'Updated classroom fan report',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.title', 'Updated classroom fan report');

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
            'title' => 'Updated classroom fan report',
        ]);
    }

    public function test_student_cannot_update_a_closed_issue(): void
    {
        $student = User::factory()->create();

        $issue = Issue::factory()->create([
            'reporter_id' => $student->id,
            'status' => 'closed',
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}",
            [
                'title' => 'Attempted update',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('issues', [
            'id' => $issue->id,
            'title' => 'Attempted update',
        ]);
    }

    public function test_admin_can_change_issue_status_and_history_is_recorded(): void
    {
        $admin = User::factory()->admin()->create();

        $issue = Issue::factory()->submitted()->create();

        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->patchJson(
            "/api/v1/issues/{$issue->id}/status",
            [
                'status' => 'resolved',
                'note' => 'The maintenance work has been completed.',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('issues', [
            'id' => $issue->id,
            'status' => 'resolved',
        ]);

        $this->assertDatabaseHas('issue_history', [
            'issue_id' => $issue->id,
            'changed_by' => $admin->id,
            'old_status' => 'submitted',
            'new_status' => 'resolved',
            'note' => 'The maintenance work has been completed.',
        ]);

        $this->assertNotNull($issue->fresh()->resolved_at);
    }
}
