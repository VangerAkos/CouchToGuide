<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TicketMessageSeeder extends Seeder
{
    private const STAFF_LINES = [
        'Thanks for contacting us, we\'re looking into it.',
        'Could you send us your booking number?',
        'This has been fixed, please check again.',
        'We\'ve issued a refund, it should arrive in 5–10 days.',
    ];

    public function run(): void
    {
        $fallbackStaff = DB::table('users')->where('role', 2)->value('id');

        foreach (DB::table('support_tickets')->get() as $ticket) {
            $staffId = $ticket->assigned_to ?? $fallbackStaff;
            // Unassigned tickets only have the user's first message.
            $count = $ticket->assigned_to ? fake()->numberBetween(2, 4) : 1;
            $time  = Carbon::parse($ticket->created_at);

            for ($k = 0; $k < $count; $k++) {
                $fromUser = $k % 2 === 0;

                DB::table('ticket_messages')->insert([
                    'ticket_id'  => $ticket->id,
                    'sender_id'  => $fromUser ? $ticket->user_id : $staffId,
                    'body'       => $fromUser ? fake()->paragraph() : fake()->randomElement(self::STAFF_LINES),
                    'created_at' => $time,
                    'updated_at' => $time,
                ]);

                $time = $time->copy()->addHours(fake()->numberBetween(1, 24));
            }
        }
    }
}
