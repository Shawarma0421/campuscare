<?php

namespace App\Observers;

use App\Models\Issue;
use App\Models\User;
use App\Notifications\IssueAssigned;
use App\Notifications\IssueStatusChanged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

class IssueObserver
{
    public function updated(Issue $issue): void
    {
        $actor = Auth::user();

        // Status changed: tell the reporter and everyone following the issue
        if ($issue->wasChanged('status')) {
            $recipients = $issue->bookmarkedBy()->get()
                ->push($issue->reporter)
                ->filter()
                ->unique('id')
                ->reject(fn (User $user) => $actor && $user->is($actor));

            Notification::send($recipients, new IssueStatusChanged(
                $issue->id,
                $issue->title,
                $issue->getOriginal('status'),
                $issue->status,
                $actor?->name,
            ));
        }

        // Newly assigned: tell the staff member (unless they assigned it to themselves)
        if ($issue->wasChanged('assigned_to') && $issue->assigned_to) {
            $assignee = $issue->assignee;

            if ($assignee && ! ($actor && $assignee->is($actor))) {
                $assignee->notify(new IssueAssigned(
                    $issue->id,
                    $issue->title,
                    $issue->priority,
                    $actor?->name,
                ));
            }
        }
    }
}
