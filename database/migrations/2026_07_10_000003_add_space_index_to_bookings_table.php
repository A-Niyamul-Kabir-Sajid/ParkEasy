<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            // Simulated space number within a lot (1..total_capacity). No FK table.
            $table->unsignedSmallInteger('space_index')->default(1)->after('parking_lot_id');
        });

        // Drop the FK on parking_lot_id first — MariaDB needs an index on the
        // FK column, and the (parking_lot_id, status) composite is what the
        // FK was bound to. Dropping the index without first dropping the FK
        // raises ER_DROP_INDEX_FK (1553).
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['parking_lot_id']);
            $table->dropIndex(['parking_lot_id', 'status']);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->index(
                ['parking_lot_id', 'space_index', 'start_time', 'end_time'],
                'bookings_slot_lookup_idx',
            );
            $table->foreign('parking_lot_id')
                ->references('id')->on('parking_lots')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['parking_lot_id']);
            $table->dropIndex('bookings_slot_lookup_idx');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->index(['parking_lot_id', 'status']);
            $table->foreign('parking_lot_id')
                ->references('id')->on('parking_lots')
                ->cascadeOnDelete();
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('space_index');
        });
    }
};
