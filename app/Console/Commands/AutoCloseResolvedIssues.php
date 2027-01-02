<?php

namespace App\Console\Commands;

use App\Models\Issue;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoCloseResolvedIssues extends Command
{
    protected $signature = 'issues:auto-close';

    protected $description = 'Close resolved issues after the number of days set in auto_close_days';

    public function handle(): int
    {
        $days = (int) Setting::valueOf('auto_close_days', 7);

        // History needs a user, so system changes are recorded under the first admin
        $systemUserId = User::where('role', 'admin')->orderBy('id')->value('id');

        $issues = Issue::where('status', 'resolved')
            ->where('resolved_at', '<=', now()->subDays($days))
            ->get();

        foreach ($issues as $issue) {
            DB::transaction(function () use ($issue, $days, $systemUserId) {
                $issue->update(['status' => 'closed']); // the observer notifies the reporter

                if ($systemUserId) {
                    $issue->history()->create([
                        'changed_by' => $systemUserId,
                        'old_status' => 'resolved',
                        'new_status' => 'closed',
                        'note' => "Closed automatically after {$days} days",
                    ]);
                }
            });
        }

        $this->info("Closed {$issues->count()} issue(s).");

        return self::SUCCESS;
    }
}
