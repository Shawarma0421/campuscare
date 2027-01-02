<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewCommentPosted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $issueId,
        public string $issueTitle,
        public string $authorName,
        public string $excerpt,
        public bool $isInternal = false,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $kind = $this->isInternal ? 'an internal note' : 'a comment';

        return [
            'issue_id' => $this->issueId,
            'issue_title' => $this->issueTitle,
            'author' => $this->authorName,
            'excerpt' => $this->excerpt,
            'is_internal' => $this->isInternal,
            'message' => "{$this->authorName} added {$kind} on \"{$this->issueTitle}\".",
        ];
    }
}
