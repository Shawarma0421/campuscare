<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\User;
use App\Notifications\IssueAssigned;
use App\Notifications\IssueStatusChanged;
use App\Notifications\NewCommentPosted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_change_notifies_reporter_and_followers_but_not_the_actor(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->create();
        $follower = User::factory()->create();
        $issue = Issue::factory()->submitted()->create(['reporter_id' => $reporter->id]);
        $follower->bookmarkedIssues()->attach($issue->id);

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/issues/{$issue->id}/status", ['status' => 'acknowledged'])
            ->assertOk();

        $this->assertSame(1, $reporter->notifications()->where('type', IssueStatusChanged::class)->count());
        $this->assertSame(1, $follower->notifications()->where('type', IssueStatusChanged::class)->count());
        $this->assertSame(0, $admin->notifications()->count());

        $this->assertSame('acknowledged', $reporter->notifications()->first()->data['new_status']);
    }

    public function test_assigning_an_issue_notifies_the_staff_member(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $issue = Issue::factory()->submitted()->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/issues/{$issue->id}/assign", ['assigned_to' => $staff->id])
            ->assertOk();

        $this->assertSame(1, $staff->notifications()->where('type', IssueAssigned::class)->count());
    }

    public function test_public_comment_notifies_reporter_and_assigned_staff(): void
    {
        $reporter = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $commenter = User::factory()->staff()->create();
        $issue = Issue::factory()->create(['reporter_id' => $reporter->id, 'assigned_to' => $staff->id]);

        Comment::factory()->create(['issue_id' => $issue->id, 'user_id' => $commenter->id]);

        $this->assertSame(1, $reporter->notifications()->where('type', NewCommentPosted::class)->count());
        $this->assertSame(1, $staff->notifications()->where('type', NewCommentPosted::class)->count());
        $this->assertSame(0, $commenter->notifications()->count());
    }

    public function test_internal_note_is_never_sent_to_the_student(): void
    {
        $reporter = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $commenter = User::factory()->staff()->create();
        $issue = Issue::factory()->create(['reporter_id' => $reporter->id, 'assigned_to' => $staff->id]);

        Comment::factory()->internal()->create(['issue_id' => $issue->id, 'user_id' => $commenter->id]);

        $this->assertSame(0, $reporter->notifications()->count());
        $this->assertSame(1, $staff->notifications()->count());
    }

    public function test_user_can_list_notifications_and_see_unread_count(): void
    {
        $user = User::factory()->create();
        $user->notify(new IssueStatusChanged(1, 'Broken light', 'submitted', 'assigned'));
        $user->notify(new IssueStatusChanged(1, 'Broken light', 'assigned', 'resolved'));

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('data.0.type', 'IssueStatusChanged');

        $this->withToken($token)
            ->getJson('/api/v1/notifications/unread-count')
            ->assertOk()
            ->assertJson(['count' => 2]);
    }

    public function test_user_can_mark_one_or_all_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $user->notify(new IssueStatusChanged(1, 'Broken light', 'submitted', 'assigned'));
        $user->notify(new IssueStatusChanged(2, 'Leaking tap', 'submitted', 'assigned'));
        $first = $user->notifications()->first();

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)->patchJson("/api/v1/notifications/{$first->id}/read")->assertOk();
        $this->assertSame(1, $user->unreadNotifications()->count());

        $this->withToken($token)->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_user_cannot_read_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $owner->notify(new IssueStatusChanged(1, 'Broken light', 'submitted', 'assigned'));
        $notification = $owner->notifications()->first();

        $intruder = User::factory()->create();

        $this->withToken($intruder->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/notifications/{$notification->id}/read")
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }
}
