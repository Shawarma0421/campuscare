<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackAndBookmarkTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Feedback ----------

    public function test_reporter_can_rate_a_resolved_issue(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->resolved()->create(['reporter_id' => $student->id]);
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/v1/issues/{$issue->id}/feedback", ['rating' => 5, 'comment' => 'Fixed fast'])
            ->assertCreated()
            ->assertJsonPath('data.rating', 5);

        $this->assertDatabaseHas('feedback', [
            'issue_id' => $issue->id,
            'user_id' => $student->id,
            'rating' => 5,
        ]);
    }

    public function test_reporter_cannot_rate_an_open_issue(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->submitted()->create(['reporter_id' => $student->id]);
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/v1/issues/{$issue->id}/feedback", ['rating' => 4])
            ->assertForbidden();

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_reporter_cannot_rate_the_same_issue_twice(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->resolved()->create(['reporter_id' => $student->id]);
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)->postJson("/api/v1/issues/{$issue->id}/feedback", ['rating' => 5])->assertCreated();
        $this->withToken($token)->postJson("/api/v1/issues/{$issue->id}/feedback", ['rating' => 1])->assertForbidden();

        $this->assertDatabaseCount('feedback', 1);
    }

    public function test_other_students_cannot_rate_an_issue(): void
    {
        $issue = Issue::factory()->resolved()->create();
        $otherStudent = User::factory()->create();
        $token = $otherStudent->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/v1/issues/{$issue->id}/feedback", ['rating' => 3])
            ->assertForbidden();
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->resolved()->create(['reporter_id' => $student->id]);
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/v1/issues/{$issue->id}/feedback", ['rating' => 6])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rating');
    }

    public function test_admin_can_view_feedback(): void
    {
        $admin = User::factory()->admin()->create();
        $feedback = Feedback::factory()->create(['rating' => 4]);

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->getJson("/api/v1/issues/{$feedback->issue_id}/feedback")
            ->assertOk()
            ->assertJsonPath('data.rating', 4);
    }

    public function test_other_students_cannot_view_feedback(): void
    {
        $otherStudent = User::factory()->create();
        $feedback = Feedback::factory()->create();

        $this->withToken($otherStudent->createToken('test-token')->plainTextToken)
            ->getJson("/api/v1/issues/{$feedback->issue_id}/feedback")
            ->assertForbidden();
    }

    // ---------- Bookmarks ----------

    public function test_user_can_follow_and_unfollow_an_issue(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->create();
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)->putJson("/api/v1/issues/{$issue->id}/bookmark")->assertNoContent();
        $this->assertDatabaseHas('bookmarks', ['user_id' => $student->id, 'issue_id' => $issue->id]);

        $this->withToken($token)->deleteJson("/api/v1/issues/{$issue->id}/bookmark")->assertNoContent();
        $this->assertDatabaseMissing('bookmarks', ['user_id' => $student->id, 'issue_id' => $issue->id]);
    }

    public function test_following_twice_does_not_create_a_duplicate(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->create();
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)->putJson("/api/v1/issues/{$issue->id}/bookmark")->assertNoContent();
        $this->withToken($token)->putJson("/api/v1/issues/{$issue->id}/bookmark")->assertNoContent();

        $this->assertDatabaseCount('bookmarks', 1);
    }

    public function test_bookmarks_list_shows_only_my_followed_issues(): void
    {
        $student = User::factory()->create();
        $followed = Issue::factory()->create();
        Issue::factory()->create(); // not followed
        $student->bookmarkedIssues()->attach($followed->id);

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->getJson('/api/v1/bookmarks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $followed->id);
    }
}
