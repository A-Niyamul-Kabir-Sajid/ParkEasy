<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id('booking_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('space_id')->constrained('parking_spaces', 'space_id')->cascadeOnDelete();
            $table->date('booking_date');
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->decimal('total_fee', 8, 2);
            $table->string('status', 16)->default('active'); // active, completed, cancelled, pending_payment
            $table->timestamps();

            $table->index(['space_id', 'start_time', 'end_time', 'status'], 'bookings_overlap_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
