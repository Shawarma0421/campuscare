<?php

namespace App\Observers;

use App\Models\Comment;
use App\Models\User;
use App\Notifications\NewCommentPosted;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class CommentObserver
{
    public function created(Comment $comment): void
    {
        $comment->loadMissing(['issue.reporter', 'issue.assignee', 'user']);
        $issue = $comment->issue;

        // The assigned staff member always hears about new comments
        $recipients = collect([$issue->assignee]);

        // Internal notes are staff-only, so students (reporter, followers) never get them
        if (! $comment->is_internal) {
            $recipients = $recipients
                ->push($issue->reporter)
                ->merge($issue->bookmarkedBy()->get());
        }

        $recipients = $recipients
            ->filter()
            ->unique('id')
            ->reject(fn (User $user) => $user->id === $comment->user_id);

        Notification::send($recipients, new NewCommentPosted(
            $issue->id,
            $issue->title,
            $comment->user->name,
            Str::limit($comment->body, 80),
            $comment->is_internal,
        ));
    }
}
