<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // FK to user_roles.id at the application layer (lookup table
            // created in a later migration). 30 = 'driver' (UserRole::Driver).
            $table->unsignedTinyInteger('role')->default(30)->index();
            $table->string('phone', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone']);
        });
    }
};
