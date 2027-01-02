<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAndAdminToolsTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Profile ----------

    public function test_user_can_update_their_name_and_phone(): void
    {
        $user = User::factory()->create();

        $this->withToken($user->createToken('test-token')->plainTextToken)
            ->patchJson('/api/v1/profile', ['name' => 'New Name', 'phone' => '0123456789'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.phone', '0123456789');
    }

    public function test_profile_update_cannot_change_role_or_status(): void
    {
        $user = User::factory()->create();

        $this->withToken($user->createToken('test-token')->plainTextToken)
            ->patchJson('/api/v1/profile', ['name' => 'Sneaky', 'role' => 'admin', 'status' => 'active'])
            ->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Sneaky', 'role' => 'student']);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = User::factory()->create();

        $this->withToken($user->createToken('test-token')->plainTextToken)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
    }

    public function test_password_change_logs_out_other_devices(): void
    {
        $user = User::factory()->create();
        $user->createToken('old-phone');
        $token = $user->createToken('this-laptop')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertOk();

        $this->assertSame(1, $user->tokens()->count());
    }

    // ---------- Audit logs ----------

    public function test_admin_can_list_and_filter_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        AuditLog::create(['user_id' => $admin->id, 'action' => 'issue.assigned', 'details' => 'Issue #1 assigned']);
        AuditLog::create(['user_id' => $admin->id, 'action' => 'user.updated', 'details' => 'User #2 status changed']);

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->getJson('/api/v1/audit-logs?action=user.updated')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'user.updated')
            ->assertJsonPath('data.0.user.id', $admin->id);
    }

    public function test_student_cannot_view_audit_logs(): void
    {
        $student = User::factory()->create();

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->getJson('/api/v1/audit-logs')
            ->assertForbidden();
    }

    // ---------- Settings ----------

    public function test_admin_can_update_a_setting_and_the_cache_is_refreshed(): void
    {
        $admin = User::factory()->admin()->create();
        Setting::create(['key' => 'auto_close_days', 'value' => '7']);

        $this->assertSame('7', Setting::valueOf('auto_close_days')); // now cached

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson('/api/v1/settings/auto_close_days', ['value' => 14])
            ->assertOk()
            ->assertJsonPath('data.value', '14');

        $this->assertSame('14', Setting::valueOf('auto_close_days'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'setting.updated', 'details' => 'auto_close_days: 7 -> 14']);
    }

    public function test_numeric_settings_reject_invalid_values(): void
    {
        $admin = User::factory()->admin()->create();
        Setting::create(['key' => 'max_upload_mb', 'value' => '5']);

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson('/api/v1/settings/max_upload_mb', ['value' => 500])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('value');
    }

    public function test_unknown_setting_returns_404(): void
    {
        $admin = User::factory()->admin()->create();

        $this->withToken($admin->createToken('test-token')->plainTextToken)
            ->patchJson('/api/v1/settings/does_not_exist', ['value' => 'x'])
            ->assertNotFound();
    }

    public function test_student_cannot_change_settings(): void
    {
        $student = User::factory()->create();
        Setting::create(['key' => 'site_name', 'value' => 'CampusCare']);

        $this->withToken($student->createToken('test-token')->plainTextToken)
            ->patchJson('/api/v1/settings/site_name', ['value' => 'Hacked'])
            ->assertForbidden();

        $this->assertDatabaseHas('settings', ['key' => 'site_name', 'value' => 'CampusCare']);
    }
}
