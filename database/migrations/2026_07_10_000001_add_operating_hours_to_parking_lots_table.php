<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parking_lots', function (Blueprint $table): void {
            $table->time('default_open_time')->after('available_spots');
            $table->time('default_close_time')->after('default_open_time');
        });
    }

    public function down(): void
    {
        Schema::table('parking_lots', function (Blueprint $table): void {
            $table->dropColumn(['default_open_time', 'default_close_time']);
        });
    }
};
