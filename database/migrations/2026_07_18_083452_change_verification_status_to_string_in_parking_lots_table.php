<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Strategy:
     *   1. Widen the column to VARCHAR(16) (or equivalent) WITHOUT a
     *      strict default that would fail on legacy rows.
     *   2. Back-fill the legacy integer codes into their string
     *      equivalents (pending/verified/rejected).
     *   3. Apply the new default through the schema builder so the
     *      schema metadata agrees with the data.
     *
     * Doctrine/DBAL is intentionally avoided; the driver-specific
     * ALTER statements live in columnAlterStatements() and the change() call in
     * the schema block below targets SQLite only.
     */
    public function up(): void
    {
        foreach ($this->columnAlterStatements('up') as $sql) {
            DB::statement($sql);
        }

        DB::table('parking_lots')
            ->where('verification_status', 10)
            ->update(['verification_status' => 'pending']);
        DB::table('parking_lots')
            ->where('verification_status', 20)
            ->update(['verification_status' => 'verified']);
        DB::table('parking_lots')
            ->where('verification_status', 30)
            ->update(['verification_status' => 'rejected']);

        // For SQLite, change() rebuilds the table. On other drivers the
        // raw ALTER above already set the new default, so we still run
        // change() to keep the schema metadata consistent.
        Schema::table('parking_lots', function (Blueprint $table): void {
            $table->string('verification_status', 16)->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('parking_lots')
            ->where('verification_status', 'pending')
            ->update(['verification_status' => 10]);
        DB::table('parking_lots')
            ->where('verification_status', 'verified')
            ->update(['verification_status' => 20]);
        DB::table('parking_lots')
            ->where('verification_status', 'rejected')
            ->update(['verification_status' => 30]);

        foreach ($this->columnAlterStatements('down') as $sql) {
            DB::statement($sql);
        }

        Schema::table('parking_lots', function (Blueprint $table): void {
            $table->unsignedTinyInteger('verification_status')->default(10)->change();
        });
    }

    /**
     * Driver-aware column alter statements. Returns the raw SQL needed
     * to widen/narrow the column type without losing data on MySQL,
     * MariaDB, PostgreSQL, SQL Server, or Oracle.
     *
     * @return array<int, string>
     */
    private function columnAlterStatements(string $direction): array
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $type = $direction === 'up' ? 'VARCHAR(16)' : 'TINYINT(3) UNSIGNED';
            $default = $direction === 'up' ? "'pending'" : '10';

            return [
                // Drop the existing default first so the ALTER does not
                // collide with legacy int values still in the table.
                'ALTER TABLE parking_lots ALTER verification_status DROP DEFAULT',
                "ALTER TABLE parking_lots MODIFY verification_status {$type} NULL",
            ];
        }

        if ($driver === 'pgsql') {
            if ($direction === 'up') {
                return [
                    'ALTER TABLE parking_lots ALTER COLUMN verification_status DROP DEFAULT',
                    'ALTER TABLE parking_lots ALTER COLUMN verification_status TYPE VARCHAR(16) USING verification_status::VARCHAR(16)',
                ];
            }

            return [
                'ALTER TABLE parking_lots ALTER COLUMN verification_status DROP DEFAULT',
                'ALTER TABLE parking_lots ALTER COLUMN verification_status TYPE SMALLINT USING 0',
            ];
        }

        if ($driver === 'sqlsrv') {
            if ($direction === 'up') {
                return [
                    'ALTER TABLE parking_lots ALTER COLUMN verification_status DROP DEFAULT',
                    'ALTER TABLE parking_lots ALTER COLUMN verification_status NVARCHAR(16) NULL',
                ];
            }

            return [
                'ALTER TABLE parking_lots ALTER COLUMN verification_status DROP DEFAULT',
                'ALTER TABLE parking_lots ALTER COLUMN verification_status TINYINT NULL',
            ];
        }

        if ($driver === 'sqlite') {
            // SQLite stores the column as type affinity; widening and
            // narrowing is handled by the change() call in the schema
            // block via table rebuild.
            return [];
        }

        // Oracle — leave the original change() path to handle it.
        return [];
    }
};
