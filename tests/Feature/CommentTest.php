<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_public_comments_but_not_internal_notes(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->submitted()->create();

        Comment::factory()->create([
            'issue_id' => $issue->id,
            'body' => 'Public progress update.',
            'is_internal' => false,
        ]);

        Comment::factory()->internal()->create([
            'issue_id' => $issue->id,
            'body' => 'Internal staff discussion.',
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson("/api/v1/issues/{$issue->id}/comments");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'Public progress update.')
            ->assertJsonMissing(['body' => 'Internal staff discussion.']);
    }

    public function test_staff_can_view_internal_notes(): void
    {
        $staff = User::factory()->staff()->create();
        $issue = Issue::factory()->submitted()->create();

        Comment::factory()->internal()->create([
            'issue_id' => $issue->id,
            'body' => 'Staff-only maintenance note.',
        ]);

        $token = $staff->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson("/api/v1/issues/{$issue->id}/comments");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'Staff-only maintenance note.')
            ->assertJsonPath('data.0.is_internal', true);
    }

    public function test_student_can_create_a_public_comment(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->submitted()->create();

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson(
            "/api/v1/issues/{$issue->id}/comments",
            [
                'body' => 'The issue is still happening.',
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('data.body', 'The issue is still happening.')
            ->assertJsonPath('data.is_internal', false)
            ->assertJsonPath('data.user.id', $student->id);

        $this->assertDatabaseHas('comments', [
            'issue_id' => $issue->id,
            'user_id' => $student->id,
            'body' => 'The issue is still happening.',
            'is_internal' => false,
        ]);
    }

    public function test_student_cannot_create_an_internal_note(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->submitted()->create();

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson(
            "/api/v1/issues/{$issue->id}/comments",
            [
                'body' => 'This should remain private.',
                'is_internal' => true,
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('comments', [
            'issue_id' => $issue->id,
            'body' => 'This should remain private.',
        ]);
    }

    public function test_staff_can_create_an_internal_note(): void
    {
        $staff = User::factory()->staff()->create();
        $issue = Issue::factory()->submitted()->create();

        $token = $staff->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson(
            "/api/v1/issues/{$issue->id}/comments",
            [
                'body' => 'Maintenance team is checking the wiring.',
                'is_internal' => true,
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('data.body', 'Maintenance team is checking the wiring.')
            ->assertJsonPath('data.is_internal', true);

        $this->assertDatabaseHas('comments', [
            'issue_id' => $issue->id,
            'user_id' => $staff->id,
            'is_internal' => true,
        ]);
    }

    public function test_user_cannot_comment_on_a_closed_issue(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->create([
            'status' => 'closed',
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson(
            "/api/v1/issues/{$issue->id}/comments",
            [
                'body' => 'Can I still comment?',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('comments', [
            'issue_id' => $issue->id,
            'body' => 'Can I still comment?',
        ]);
    }

    public function test_comment_body_is_required_and_has_a_maximum_length(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->submitted()->create();

        $token = $student->createToken('test-token')->plainTextToken;

        $missingBodyResponse = $this->withToken($token)->postJson(
            "/api/v1/issues/{$issue->id}/comments",
            []
        );

        $missingBodyResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $longBodyResponse = $this->withToken($token)->postJson(
            "/api/v1/issues/{$issue->id}/comments",
            [
                'body' => str_repeat('A', 2001),
            ]
        );

        $longBodyResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }

    public function test_comment_author_can_delete_own_comment(): void
    {
        $student = User::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $student->id,
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->deleteJson("/api/v1/comments/{$comment->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_student_cannot_delete_another_users_comment(): void
    {
        $student = User::factory()->create();

        $anotherStudent = User::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $anotherStudent->id,
        ]);

        $token = $student->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->deleteJson("/api/v1/comments/{$comment->id}");

        $response->assertForbidden();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_admin_can_delete_another_users_comment_and_create_audit_log(): void
    {
        $admin = User::factory()->admin()->create();

        $student = User::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $student->id,
        ]);

        $token = $admin->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)
            ->deleteJson("/api/v1/comments/{$comment->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'comment.moderated',
        ]);
    }
}
