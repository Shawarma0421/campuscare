<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use App\Models\Issue;
use App\Models\IssueHistory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Departments ----------
        $it    = Department::create(['name' => 'IT Services',              'email' => 'it@campus.edu',           'sla_hours' => 24]);
        $fac   = Department::create(['name' => 'Facilities & Maintenance', 'email' => 'facilities@campus.edu',   'sla_hours' => 48]);
        $house = Department::create(['name' => 'Housekeeping',             'email' => 'housekeeping@campus.edu', 'sla_hours' => 72]);

        // ---------- Users (password for all = "password") ----------
        $admin    = $this->makeUser('System Admin',  'admin@campus.edu',    'admin',   null);
        $ahmed    = $this->makeUser('Ahmed Ali',     'ahmed@campus.edu',    'staff',   $it->id);
        $sara     = $this->makeUser('Sara Hassan',   'sara@campus.edu',     'staff',   $fac->id);
        $omar     = $this->makeUser('Omar Yusuf',    'omar@campus.edu',     'staff',   $house->id);
        $student1 = $this->makeUser('Mahmoud Adam',  'student1@campus.edu', 'student', null);
        $student2 = $this->makeUser('Aisha Ibrahim', 'student2@campus.edu', 'student', null);

        // Department heads
        $it->update(['head_user_id' => $ahmed->id]);
        $fac->update(['head_user_id' => $sara->id]);
        $house->update(['head_user_id' => $omar->id]);

        // ---------- Categories (from the brief) ----------
        $categories = collect([
            ['name' => 'Wi-Fi/Network',       'icon' => 'wifi',   'color_code' => '#3B82F6', 'default_priority' => 'high'],
            ['name' => 'Electrical',          'icon' => 'bolt',   'color_code' => '#F59E0B', 'default_priority' => 'high'],
            ['name' => 'Plumbing',            'icon' => 'droplet','color_code' => '#06B6D4', 'default_priority' => 'medium'],
            ['name' => 'Cleanliness',         'icon' => 'broom',  'color_code' => '#10B981', 'default_priority' => 'low'],
            ['name' => 'Furniture/Equipment', 'icon' => 'chair',  'color_code' => '#8B5CF6', 'default_priority' => 'low'],
            ['name' => 'Safety',              'icon' => 'shield', 'color_code' => '#EF4444', 'default_priority' => 'high'],
            ['name' => 'Other',               'icon' => 'dots',   'color_code' => '#6B7280', 'default_priority' => 'medium'],
        ])->mapWithKeys(fn ($c) => [$c['name'] => Category::create($c)]);

        // ---------- Issues (different statuses to test the workflow) ----------
        $issue1 = $student1->reportedIssues()->create([
            'title' => 'Wi-Fi down in library',
            'description' => 'No internet connection in the reading hall.',
            'category_id' => $categories['Wi-Fi/Network']->id,
            'priority' => 'high',
            'status' => 'in_progress',
            'location_building' => 'Library', 'location_floor' => '2', 'location_room' => 'Reading Hall',
            'assigned_to' => $ahmed->id,
            'department_id' => $it->id,
        ]);

        $issue2 = $student2->reportedIssues()->create([
            'title' => 'Broken ceiling light',
            'description' => 'Light flickering then stopped working.',
            'category_id' => $categories['Electrical']->id,
            'priority' => 'medium',
            'status' => 'resolved',
            'location_building' => 'Block A', 'location_floor' => '1', 'location_room' => 'A-104',
            'assigned_to' => $sara->id,
            'department_id' => $fac->id,
            'resolved_at' => now()->subDay(),
        ]);

        $issue3 = $student1->reportedIssues()->create([
            'title' => 'Leaking tap',
            'description' => 'Tap in bathroom leaking all night.',
            'category_id' => $categories['Plumbing']->id,
            'priority' => 'medium',
            'status' => 'submitted',
            'location_building' => 'Hostel B', 'location_floor' => '3', 'location_room' => 'Bathroom 3F',
        ]);

        $issue4 = $student2->reportedIssues()->create([
            'title' => 'Classroom not cleaned',
            'description' => 'Rubbish left on the floor since Monday.',
            'category_id' => $categories['Cleanliness']->id,
            'priority' => 'low',
            'status' => 'closed',
            'location_building' => 'Block C', 'location_floor' => 'G', 'location_room' => 'C-001',
            'assigned_to' => $omar->id,
            'department_id' => $house->id,
            'resolved_at' => now()->subDays(4),
        ]);

        $issue5 = $student1->reportedIssues()->create([
            'title' => 'Broken chair',
            'description' => 'Chair leg is broken.',
            'category_id' => $categories['Furniture/Equipment']->id,
            'priority' => 'low',
            'status' => 'assigned',
            'location_building' => 'Block A', 'location_floor' => '2', 'location_room' => 'A-210',
            'assigned_to' => $sara->id,
            'department_id' => $fac->id,
        ]);

        // Backdate created_at so analytics (resolution time) look realistic
        $issue1->forceFill(['created_at' => now()->subDays(2)])->save();
        $issue2->forceFill(['created_at' => now()->subDays(3)])->save();
        $issue4->forceFill(['created_at' => now()->subDays(6)])->save();
        $issue5->forceFill(['created_at' => now()->subDay()])->save();

        // ---------- Comments (public + internal) ----------
        $issue1->comments()->create(['user_id' => $student1->id, 'body' => 'Still no connection this morning.',           'is_internal' => false]);
        $issue1->comments()->create(['user_id' => $ahmed->id,    'body' => 'Router in hall needs replacement - ordered.', 'is_internal' => true]);
        $issue2->comments()->create(['user_id' => $sara->id,     'body' => 'Light replaced. Please confirm it works.',     'is_internal' => false]);

        // ---------- Attachments ----------
        $issue1->attachments()->create([
            'filename' => 'wifi_error.jpg',
            'filepath' => 'issues/1/wifi_error.jpg',
            'file_type' => 'image/jpeg',
            'file_size' => 245000,
            'uploaded_by' => $student1->id,
        ]);

        // ---------- Bookmarks (many-to-many) ----------
        $student2->bookmarkedIssues()->attach($issue1->id);
        $student1->bookmarkedIssues()->attach($issue2->id);

        // ---------- Feedback (only on resolved/closed issues) ----------
        $issue2->feedback()->create(['user_id' => $student2->id, 'rating' => 5, 'comment' => 'Fixed quickly, thanks!']);
        $issue4->feedback()->create(['user_id' => $student2->id, 'rating' => 4, 'comment' => 'Good, but took a while.']);

        // ---------- Issue history (status timeline) ----------
        $history = [
            [$issue1, $student1, null,          'submitted',   'Issue reported'],
            [$issue1, $admin,    'submitted',   'assigned',    'Assigned to IT'],
            [$issue1, $ahmed,    'assigned',    'in_progress', 'Investigating router'],
            [$issue2, $student2, null,          'submitted',   'Issue reported'],
            [$issue2, $sara,     'in_progress', 'resolved',    'Bulb replaced'],
        ];

        foreach ($history as [$issue, $user, $old, $new, $note]) {
            IssueHistory::create([
                'issue_id' => $issue->id,
                'changed_by' => $user->id,
                'old_status' => $old,
                'new_status' => $new,
                'note' => $note,
            ]);
        }

        // ---------- Settings ----------
        Setting::create(['key' => 'site_name',       'value' => 'CampusCare', 'description' => 'Application name']);
        Setting::create(['key' => 'max_upload_mb',   'value' => '5',          'description' => 'Max photo upload size in MB']);
        Setting::create(['key' => 'auto_close_days', 'value' => '7',          'description' => 'Auto-close resolved issues after N days']);

        // ---------- Audit logs ----------
        AuditLog::create(['user_id' => $admin->id, 'action' => 'login',        'details' => 'Admin logged in',                'ip_address' => '127.0.0.1', 'user_agent' => 'Seeder']);
        AuditLog::create(['user_id' => $admin->id, 'action' => 'issue.assign', 'details' => 'Issue #1 assigned to Ahmed Ali', 'ip_address' => '127.0.0.1', 'user_agent' => 'Seeder']);

        // ---------- Bulk demo data for dashboards & analytics ----------
        $students = User::factory(20)->create();

        // each department mapped to its staff member
        $staffByDept = [
            $it->id    => $ahmed->id,
            $fac->id   => $sara->id,
            $house->id => $omar->id,
        ];

        Issue::factory(150)
            ->recycle($students)              // reporters = the 20 students
            ->recycle($categories->values())  // use the 7 real categories
            ->state(function (array $attributes) use ($staffByDept) {
                // unassigned statuses keep no staff/department
                if (in_array($attributes['status'], ['submitted', 'acknowledged'])) {
                    return [];
                }
                $deptId = array_rand($staffByDept);
                return ['department_id' => $deptId, 'assigned_to' => $staffByDept[$deptId]];
            })
            ->create();

        // ~70% of resolved/closed issues get a rating from their reporter
        Issue::whereIn('status', ['resolved', 'closed'])
            ->where('id', '>', 5)
            ->get()
            ->each(function (Issue $issue) {
                if (fake()->boolean(70)) {
                    $issue->feedback()->create([
                        'user_id' => $issue->reporter_id,
                        'rating' => fake()->numberBetween(2, 5),
                        'comment' => fake()->sentence(),
                    ]);
                }
            });
    }

    /**
     * role & status are not fillable, so we use forceCreate here (seeder = trusted code).
     */
    private function makeUser(string $name, string $email, string $role, ?int $departmentId): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => 'password', // hashed automatically by the 'hashed' cast
            'role' => $role,
            'department_id' => $departmentId,
            'status' => 'active',
        ]);
    }
}