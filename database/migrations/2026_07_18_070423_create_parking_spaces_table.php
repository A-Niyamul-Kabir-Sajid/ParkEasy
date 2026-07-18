<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_spaces', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parking_lot_id')
                ->constrained('parking_lots')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('space_index');
            $table->string('size')->default('standard');
            $table->unsignedTinyInteger('status')->default(10);
            $table->timestamps();

            $table->unique(['parking_lot_id', 'space_index'], 'parking_spaces_space_idx_uniq');
            $table->index(['parking_lot_id', 'status'], 'parking_spaces_lot_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parking_spaces');
    }
};
