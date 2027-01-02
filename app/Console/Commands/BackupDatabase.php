<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Save a JSON backup of all CampusCare data';

    public function handle(DatabaseBackup $backup): int
    {
        $name = $backup->create();

        $this->info("Backup saved: {$name}");

        return self::SUCCESS;
    }
}
