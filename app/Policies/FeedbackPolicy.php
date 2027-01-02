<?php

namespace App\Policies;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FeedbackPolicy
{
    // Brief: "one feedback/rating per user per issue after resolution"
    public function create(User $user, Issue $issue): Response
    {
        if ($issue->reporter_id !== $user->id) {
            return Response::deny('Only the person who reported this issue can rate it.');
        }

        if (! in_array($issue->status, ['resolved', 'closed'], true)) {
            return Response::deny('You can rate an issue only after it has been resolved.');
        }

        if ($issue->feedback()->where('user_id', $user->id)->exists()) {
            return Response::deny('You have already rated this issue.');
        }

        return Response::allow();
    }

    // The reporter, the assigned staff member and admins can read the rating
    public function view(User $user, Issue $issue): bool
    {
        return $user->isAdmin()
            || $issue->reporter_id === $user->id
            || $issue->assigned_to === $user->id;
    }
}
