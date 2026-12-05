<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            // No cascade on users/guides: booking records are financial history.
            $table->foreignId('traveler_id')->constrained('users');
            $table->foreignId('guide_id')->constrained('guide_data');
            $table->foreignId('tour_id')->nullable()->constrained('tours')->nullOnDelete();
            $table->foreignId('venue_event_id')->nullable()->constrained('venues_events')->nullOnDelete();
            $table->date('booking_date');
            $table->time('start_time');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('guests');
            $table->decimal('price_total', 10, 2);
            $table->decimal('commission_amount', 10, 2);
            $table->string('currency', 3);
            $table->text('meeting_preferences')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'refunded', 'disputed'])
                ->default('pending');
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['guide_id', 'booking_date']);
            $table->index(['traveler_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
