<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addRole = ! Schema::hasColumn('users', 'role');
        $addDepartmentId = ! Schema::hasColumn('users', 'department_id');
        $addPhone = ! Schema::hasColumn('users', 'phone');
        $addStatus = ! Schema::hasColumn('users', 'status');

        if ($addRole || $addDepartmentId || $addPhone || $addStatus) {
            Schema::table('users', function (Blueprint $table) use (
                $addRole,
                $addDepartmentId,
                $addPhone,
                $addStatus
            ) {
                if ($addRole) {
                    $table->enum('role', ['student', 'staff', 'admin'])
                        ->default('student');
                }

                if ($addDepartmentId) {
                    $table->unsignedBigInteger('department_id')->nullable();
                }

                if ($addPhone) {
                    $table->string('phone', 20)->nullable();
                }

                if ($addStatus) {
                    $table->enum('status', ['active', 'pending', 'disabled'])
                        ->default('pending');
                }
            });
        }
    }

    public function down(): void
    {
        $columns = [];

        foreach (['role', 'department_id', 'phone', 'status'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                $columns[] = $column;
            }
        }

        if (! empty($columns)) {
            Schema::table('users', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
