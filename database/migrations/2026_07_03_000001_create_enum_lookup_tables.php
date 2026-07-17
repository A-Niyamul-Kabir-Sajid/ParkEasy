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
     * Creates three lookup tables that back the PHP enum classes
     * (UserRole, ParkingLotVerificationStatus, BookingStatus).
     *
     * Hard-coded numeric ids keep the enum PHP class a 1:1 mirror
     * of the lookup rows, so `$enum->value` returns the foreign key
     * directly without any DB round-trip.
     */
    public function up(): void
    {
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id');
            $table->string('name', 32)->unique();
            $table->primary('id', 'user_roles_pk');
        });

        // Oracle 11g hard-caps identifier length at 30 chars. The fully
        // descriptive name 'parking_lot_verification_statuses' is 36 chars,
        // so we use the abbreviated 'lot_verification_statuses' (25).
        Schema::create('lot_verification_statuses', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id');
            $table->string('name', 32)->unique();
            $table->primary('id', 'lot_verif_statuses_pk');
        });

        Schema::create('booking_statuses', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id');
            $table->string('name', 32)->unique();
            $table->primary('id', 'booking_statuses_pk');
        });

        // Seed lookup rows. The integer ids are intentionally
        // hard-coded so they match the PHP enum cases exactly.
        DB::table('user_roles')->insert([
            ['id' => 10, 'name' => 'admin'],
            ['id' => 20, 'name' => 'owner'],
            ['id' => 30, 'name' => 'driver'],
        ]);

        DB::table('lot_verification_statuses')->insert([
            ['id' => 10, 'name' => 'pending'],
            ['id' => 20, 'name' => 'verified'],
            ['id' => 30, 'name' => 'rejected'],
        ]);

        DB::table('booking_statuses')->insert([
            ['id' => 10, 'name' => 'active'],
            ['id' => 20, 'name' => 'completed'],
            ['id' => 30, 'name' => 'cancelled'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_statuses');
        Schema::dropIfExists('lot_verification_statuses');
        Schema::dropIfExists('user_roles');
    }
};
