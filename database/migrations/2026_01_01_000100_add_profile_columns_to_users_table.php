<?php

use Datalogix\Guardian\Support\Database\GuardianColumns;
use Datalogix\Guardian\Support\Database\UserTables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = UserTables::of(__FILE__);
        UserTables::ensureExist($tables);

        foreach ($tables as [$connection, $tableName]) {
            $schema = Schema::connection($connection);

            foreach ($this->columns() as $column => $define) {
                if (! $schema->hasColumn($tableName, $column)) {
                    $schema->table($tableName, fn (Blueprint $table): ColumnDefinition => GuardianColumns::mark($define($table, $column)->nullable()));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (UserTables::of(__FILE__) as [$connection, $tableName]) {
            $schema = Schema::connection($connection);

            if (! $schema->hasTable($tableName)) {
                continue;
            }

            $added = GuardianColumns::marked($schema, $tableName, array_keys($this->columns()));

            if ($added !== []) {
                $schema->table($tableName, fn (Blueprint $table) => $table->dropColumn($added));
            }
        }
    }

    /**
     * By name, with how to define them.
     *
     * @return array<string, Closure(Blueprint, string): ColumnDefinition>
     */
    protected function columns(): array
    {
        return [
            config('guardian-account.columns.locale') ?? 'locale' => fn (Blueprint $table, string $column) => $table->string($column, 64),
            config('guardian-account.columns.timezone') ?? 'timezone' => fn (Blueprint $table, string $column) => $table->string($column, 64),
            config('guardian-account.columns.avatar_path') ?? 'avatar_path' => fn (Blueprint $table, string $column) => $table->string($column, 255),
            config('guardian-account.columns.email_change_undo_until') ?? 'email_change_undo_until' => fn (Blueprint $table, string $column) => $table->timestamp($column),
        ];
    }
};
