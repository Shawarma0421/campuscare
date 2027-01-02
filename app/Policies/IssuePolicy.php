<?php

namespace App\Policies;

use App\Models\Issue;
use App\Models\User;

class IssuePolicy
{
    // Any logged-in user can browse and view issues (students can follow/bookmark others' issues)
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Issue $issue): bool
    {
        return true;
    }

    // Any logged-in user can report an issue
    public function create(User $user): bool
    {
        return true;
    }

    // Brief: "Reporters may edit their own open issues". Admins can edit any issue.
    public function update(User $user, Issue $issue): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $issue->reporter_id === $user->id
            && ! in_array($issue->status, ['resolved', 'closed'], true);
    }

    // Brief: staff update the status of issues assigned to them; admins can update any
    public function updateStatus(User $user, Issue $issue): bool
    {
        return $user->isAdmin()
            || ($user->isStaff() && $issue->assigned_to === $user->id);
    }

    // Brief: admins assign issues to departments and staff
    public function assign(User $user, Issue $issue): bool
    {
        return $user->isAdmin();
    }

    // Brief: admin-only deletion (soft delete)
    public function delete(User $user, Issue $issue): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Issue $issue): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Issue $issue): bool
    {
        return false; // nobody permanently deletes; we keep the audit trail
    }
}
