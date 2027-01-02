<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;
use InvalidArgumentException;

class RestoreDatabase extends Command
{
    protected $signature = 'backup:restore {name : File name, e.g. backup-20270102-030000.json} {--force : Skip the confirmation}';

    protected $description = 'Replace all CampusCare data with a backup';

    public function handle(DatabaseBackup $backup): int
    {
        if (! $this->option('force') && ! $this->confirm('This replaces ALL current data. Continue?')) {
            return self::FAILURE;
        }

        try {
            $counts = $backup->restore($this->argument('name'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Table', 'Rows'], collect($counts)->map(fn ($rows, $table) => [$table, $rows])->values()->all());

        return self::SUCCESS;
    }
}
