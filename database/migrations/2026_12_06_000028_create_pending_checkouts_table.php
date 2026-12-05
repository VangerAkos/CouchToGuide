<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What a traveler is paying for while they are on PayPal's site.
     * The row is removed as soon as the payment is captured (or fails).
     */
    public function up(): void
    {
        Schema::create('pending_checkouts', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique(); // PayPal order id
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->unsignedBigInteger('slot_id');
            $table->unsignedSmallInteger('guests');
            $table->text('meeting_preferences')->nullable();
            $table->decimal('total', 10, 2);
            $table->string('currency', 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_checkouts');
    }
};
