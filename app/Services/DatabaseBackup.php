<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class DatabaseBackup
{
    // Parents before children, so rows can be inserted in this order and deleted in reverse
    public const TABLES = [
        'departments',
        'users',
        'categories',
        'issues',
        'comments',
        'attachments',
        'bookmarks',
        'feedback',
        'issue_history',
        'settings',
        'audit_logs',
        'notifications',
    ];

    public const NAME_PATTERN = 'backup-[0-9]{8}-[0-9]{6}\.json';

    private const FOLDER = 'backups';

    // Saves every table as JSON and returns the file name
    public function create(): string
    {
        $tables = [];

        foreach (self::TABLES as $table) {
            $tables[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
        }

        $name = 'backup-'.now()->format('Ymd-His').'.json';

        Storage::disk('local')->put(self::FOLDER.'/'.$name, json_encode([
            'created_at' => now()->toIso8601String(),
            'tables' => $tables,
        ]));

        return $name;
    }

    // Newest first
    public function list(): array
    {
        $disk = Storage::disk('local');

        return collect($disk->files(self::FOLDER))
            ->filter(fn ($path) => preg_match('/^'.self::NAME_PATTERN.'$/', basename($path)))
            ->map(fn ($path) => [
                'name' => basename($path),
                'size' => $disk->size($path),
                'created_at' => date(DATE_ATOM, $disk->lastModified($path)),
            ])
            ->sortByDesc('name')
            ->values()
            ->all();
    }

    // Replaces the data in every table with the backup and returns the row count per table
    public function restore(string $name): array
    {
        if (! preg_match('/^'.self::NAME_PATTERN.'$/', $name) || ! Storage::disk('local')->exists(self::FOLDER.'/'.$name)) {
            throw new InvalidArgumentException('Backup not found.');
        }

        $backup = json_decode(Storage::disk('local')->get(self::FOLDER.'/'.$name), true);
        $tables = $backup['tables'] ?? null;

        if (! is_array($tables)) {
            throw new InvalidArgumentException('Backup file is not valid.');
        }

        return DB::transaction(function () use ($tables) {
            foreach (array_reverse(self::TABLES) as $table) {
                DB::table($table)->delete();
            }

            // users and departments point at each other, so department heads are set after users exist
            $heads = [];
            $counts = [];

            foreach (self::TABLES as $table) {
                $rows = $tables[$table] ?? [];

                if ($table === 'departments') {
                    foreach ($rows as $i => $row) {
                        $heads[$row['id']] = $row['head_user_id'] ?? null;
                        $rows[$i]['head_user_id'] = null;
                    }
                }

                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                }

                $counts[$table] = count($rows);
            }

            foreach (array_filter($heads) as $departmentId => $userId) {
                DB::table('departments')->where('id', $departmentId)->update(['head_user_id' => $userId]);
            }

            return $counts;
        });
    }
}
