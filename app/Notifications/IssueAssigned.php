<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class IssueAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $issueId,
        public string $issueTitle,
        public string $priority,
        public ?string $assignedBy = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'issue_id' => $this->issueId,
            'issue_title' => $this->issueTitle,
            'priority' => $this->priority,
            'assigned_by' => $this->assignedBy,
            'message' => "You have been assigned \"{$this->issueTitle}\" ({$this->priority} priority).",
        ];
    }
}
