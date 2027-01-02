<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\DatabaseBackup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class BackupController extends Controller
{
    public function __construct(private DatabaseBackup $backup) {}

    // GET /api/v1/admin/backups
    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->backup->list()]);
    }

    // POST /api/v1/admin/backups
    public function store(Request $request): JsonResponse
    {
        $name = $this->backup->create();

        $this->audit($request, 'backup.created', "Backup {$name} created");

        return response()->json(['data' => ['name' => $name]], 201);
    }

    // POST /api/v1/admin/backups/{name}/restore  (body: {"confirm": "RESTORE"})
    public function restore(Request $request, string $name): JsonResponse
    {
        // Restoring wipes current data, so the admin has to type RESTORE on purpose
        $request->validate(['confirm' => ['required', 'in:RESTORE']]);

        try {
            $counts = $this->backup->restore($name);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        // Logged after the restore, otherwise the restore would wipe this entry
        $this->audit($request, 'backup.restored', "Data restored from {$name}");

        return response()->json(['data' => ['name' => $name, 'rows' => $counts]]);
    }

    private function audit(Request $request, string $action, string $details): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'details' => $details,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
