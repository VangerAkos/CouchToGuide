<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guide_data', function (Blueprint $table) {
            // Withdrawals are paused for a while after the payout account changes.
            $table->timestamp('payout_iban_changed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('guide_data', function (Blueprint $table) {
            $table->dropColumn('payout_iban_changed_at');
        });
    }
};
