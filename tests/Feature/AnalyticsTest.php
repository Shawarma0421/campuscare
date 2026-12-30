<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_gets_sla_summary(): void
    {
        $this->freezeTime();

        $admin = User::factory()->admin()->create();
        $department = Department::factory()->create(['sla_hours' => 24]);

        // Resolved in 10 hours: within the 24h SLA
        Issue::factory()->create([
            'status' => 'resolved',
            'department_id' => $department->id,
            'created_at' => now()->subHours(20),
            'resolved_at' => now()->subHours(10),
        ]);

        // Closed after 30 hours: breached the SLA
        Issue::factory()->create([
            'status' => 'closed',
            'department_id' => $department->id,
            'created_at' => now()->subHours(40),
            'resolved_at' => now()->subHours(10),
        ]);

        // Open for 48 hours: overdue
        Issue::factory()->create([
            'status' => 'in_progress',
            'department_id' => $department->id,
            'created_at' => now()->subHours(48),
            'resolved_at' => null,
        ]);

        // Open for 2 hours: still within the SLA
        Issue::factory()->submitted()->create([
            'department_id' => $department->id,
            'created_at' => now()->subHours(2),
        ]);

        $token = $admin->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/admin/analytics')
            ->assertOk()
            ->assertJson([
                'total' => 4,
                'open' => 2,
                'completed' => 2,
                'overdue' => 1,
                'compliant' => 1,
                'mean_hours' => 20,
                'compliance_percent' => 50,
            ])
            ->assertJsonStructure([
                'as_of',
                'categories' => [['label', 'count']],
                'locations' => [['label', 'count']],
            ]);
    }

    public function test_admin_can_filter_analytics_by_category(): void
    {
        $admin = User::factory()->admin()->create();
        $wifi = Category::factory()->create(['name' => 'Wi-Fi']);
        $plumbing = Category::factory()->create(['name' => 'Plumbing']);

        Issue::factory()->count(3)->create(['category_id' => $wifi->id]);
        Issue::factory()->count(2)->create(['category_id' => $plumbing->id]);

        $token = $admin->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/v1/admin/analytics?category_id={$wifi->id}")
            ->assertOk()
            ->assertJson(['total' => 3])
            ->assertJsonPath('categories.0', ['label' => 'Wi-Fi', 'count' => 3]);
    }

    public function test_student_cannot_view_admin_analytics(): void
    {
        $student = User::factory()->create();
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/admin/analytics')
            ->assertForbidden();
    }

    public function test_staff_sees_counts_of_their_own_assigned_issues(): void
    {
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();

        Issue::factory()->count(2)->create(['status' => 'in_progress', 'assigned_to' => $staff->id]);
        Issue::factory()->create(['status' => 'resolved', 'assigned_to' => $staff->id, 'resolved_at' => now()]);
        Issue::factory()->create(['status' => 'in_progress', 'assigned_to' => $otherStaff->id]);

        $token = $staff->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/staff/counts')
            ->assertOk()
            ->assertJson(['page' => 1, 'total' => 3])
            ->assertJsonCount(6, 'data')
            ->assertJsonFragment(['label' => 'in_progress', 'count' => 2])
            ->assertJsonFragment(['label' => 'resolved', 'count' => 1])
            ->assertJsonFragment(['label' => 'submitted', 'count' => 0]);
    }

    public function test_student_cannot_view_staff_counts(): void
    {
        $student = User::factory()->create();
        $token = $student->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/staff/counts')
            ->assertForbidden();
    }
}
