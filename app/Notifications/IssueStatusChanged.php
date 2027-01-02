<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class IssueStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    // Plain values (not the Issue model) so the message keeps the status from the moment it changed
    public function __construct(
        public int $issueId,
        public string $issueTitle,
        public ?string $oldStatus,
        public string $newStatus,
        public ?string $changedBy = null,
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
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'changed_by' => $this->changedBy,
            'message' => "\"{$this->issueTitle}\" is now ".str_replace('_', ' ', $this->newStatus).'.',
        ];
    }
}
