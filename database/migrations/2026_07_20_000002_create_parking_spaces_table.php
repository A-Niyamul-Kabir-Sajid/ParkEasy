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
        Schema::create('parking_spaces', function (Blueprint $table) {
            $table->id('space_id');
            $table->foreignId('lot_id')->constrained('parking_lots', 'lot_id')->cascadeOnDelete();
            $table->integer('space_number');
            $table->string('status', 16)->default('open'); // open, maintenance
            $table->timestamps();

            $table->unique(['lot_id', 'space_number'], 'parking_spaces_lot_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parking_spaces');
    }
};
