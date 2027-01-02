<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\Setting;
use App\Models\User;
use App\Services\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Auto-close ----------

    public function test_old_resolved_issues_are_closed_automatically(): void
    {
        User::factory()->admin()->create();
        Setting::create(['key' => 'auto_close_days', 'value' => '7']);

        $old = Issue::factory()->create(['status' => 'resolved', 'resolved_at' => now()->subDays(10)]);
        $recent = Issue::factory()->create(['status' => 'resolved', 'resolved_at' => now()->subDays(2)]);
        $open = Issue::factory()->create(['status' => 'in_progress', 'resolved_at' => null]);

        $this->artisan('issues:auto-close')->assertSuccessful();

        $this->assertSame('closed', $old->fresh()->status);
        $this->assertSame('resolved', $recent->fresh()->status);
        $this->assertSame('in_progress', $open->fresh()->status);
        $this->assertDatabaseHas('issue_history', ['issue_id' => $old->id, 'new_status' => 'closed']);
    }

    // ---------- Backup and restore ----------

    public function test_admin_can_create_and_list_backups(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('test-token')->plainTextToken;

        $name = $this->withToken($token)
            ->postJson('/api/v1/admin/backups')
            ->assertCreated()
            ->json('data.name');

        Storage::disk('local')->assertExists("backups/{$name}");

        $this->withToken($token)
            ->getJson('/api/v1/admin/backups')
            ->assertOk()
            ->assertJsonPath('data.0.name', $name);
    }

    public function test_restore_brings_back_deleted_data(): void
    {
        Storage::fake('local');
        User::factory()->admin()->create();
        $issue = Issue::factory()->create(['title' => 'Keep me']);

        $backup = app(DatabaseBackup::class);
        $name = $backup->create();

        $issue->forceDelete();
        $this->assertDatabaseMissing('issues', ['title' => 'Keep me']);

        $backup->restore($name);

        $this->assertDatabaseHas('issues', ['id' => $issue->id, 'title' => 'Keep me']);
    }

    public function test_restore_needs_typed_confirmation(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $name = app(DatabaseBackup::class)->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->postJson("/api/v1/admin/backups/{$name}/restore", ['confirm' => 'yes'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('confirm');
    }

    public function test_student_cannot_create_backups(): void
    {
        $student = User::factory()->create();

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->postJson('/api/v1/admin/backups')
            ->assertForbidden();
    }

    // ---------- Comment moderation ----------

    public function test_hidden_comment_disappears_for_students_but_admin_still_sees_it(): void
    {
        $admin = User::factory()->admin()->create();
        $issue = Issue::factory()->create();
        $comment = Comment::factory()->create(['issue_id' => $issue->id]);

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/comments/{$comment->id}/moderation", ['hidden' => true])
            ->assertOk()
            ->assertJsonPath('data.is_hidden', true);

        $this->assertNotNull($comment->fresh()->hidden_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'comment.hidden']);

        $this->getJson("/api/v1/issues/{$issue->id}/comments")
            ->assertOk()
            ->assertJsonCount(1, 'data'); // still the admin here
    }

    public function test_students_do_not_receive_hidden_comments(): void
    {
        $student = User::factory()->create();
        $issue = Issue::factory()->create();
        Comment::factory()->create(['issue_id' => $issue->id]);
        Comment::factory()->create(['issue_id' => $issue->id])->forceFill(['hidden_at' => now()])->save();

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->getJson("/api/v1/issues/{$issue->id}/comments")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_student_cannot_hide_comments(): void
    {
        $student = User::factory()->create();
        $comment = Comment::factory()->create();

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->patchJson("/api/v1/comments/{$comment->id}/moderation", ['hidden' => true])
            ->assertForbidden();
    }
}
