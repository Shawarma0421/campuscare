<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\User;

class CommentPolicy
{
    // Brief: internal notes are visible only to staff/admin
    public function viewInternal(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function createInternal(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    // Anyone logged in can comment, except on closed issues
    public function create(User $user, Issue $issue): bool
    {
        return $issue->status !== 'closed';
    }

    // Authors can delete their own comment; admins can moderate any comment
    public function delete(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id || $user->isAdmin();
    }
}
