<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained('guide_data')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained('cities');
            $table->foreignId('venue_event_id')->nullable()->constrained('venues_events')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('price_per_hour', 10, 2);
            $table->unsignedSmallInteger('max_group_size');
            $table->string('meeting_point_name');
            $table->decimal('meeting_point_lat', 10, 7)->nullable();
            $table->decimal('meeting_point_lng', 10, 7)->nullable();
            $table->enum('status', ['active', 'paused', 'draft'])->default('draft');
            $table->timestamps();

            $table->index(['city_id', 'status']);
            $table->index('guide_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tours');
    }
};
