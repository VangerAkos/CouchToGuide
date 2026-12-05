<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guide_data', function (Blueprint $table) {
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->decimal('price_per_hour', 10, 2)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->decimal('response_rate', 5, 2)->nullable();
            $table->boolean('is_active')->default(false);

            $table->unique('user_id'); // one guide profile per user
        });
    }

    public function down(): void
    {
        Schema::table('guide_data', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropForeign(['city_id']);
            $table->dropColumn([
                'city_id', 'price_per_hour', 'rating_avg',
                'review_count', 'response_rate', 'is_active',
            ]);
        });
    }
};
