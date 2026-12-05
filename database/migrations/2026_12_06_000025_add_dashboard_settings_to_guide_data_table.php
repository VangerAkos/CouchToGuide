<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guide_data', function (Blueprint $table) {
            $table->string('default_meeting_point')->nullable();
            $table->boolean('notify_booking_requests')->default(true);
            $table->boolean('notify_meetup_reminders')->default(true);
            $table->text('payout_iban')->nullable(); // stored encrypted
        });
    }

    public function down(): void
    {
        Schema::table('guide_data', function (Blueprint $table) {
            $table->dropColumn([
                'default_meeting_point', 'notify_booking_requests',
                'notify_meetup_reminders', 'payout_iban',
            ]);
        });
    }
};
