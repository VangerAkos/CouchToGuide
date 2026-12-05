<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable();
            $table->string('avatar_url')->nullable();
            $table->enum('admin_role', ['super_admin', 'moderator', 'support'])->nullable();
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->string('preferred_language', 10)->nullable();
            $table->string('preferred_currency', 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'avatar_url', 'admin_role', 'status',
                'preferred_language', 'preferred_currency',
            ]);
        });
    }
};
