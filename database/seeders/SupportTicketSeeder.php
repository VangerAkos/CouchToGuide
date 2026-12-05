<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SupportTicketSeeder extends Seeder
{
    private const SUBJECTS = [
        'I was charged twice',
        'Can\'t reset my password',
        'Guide didn\'t show up',
        'How do I change my booking date?',
        'Payout still not received',
        'Delete my account',
        'Wrong currency shown at checkout',
        'App shows the wrong meeting point',
        'Request to change my email',
        'Question about cancellation policy',
    ];

    public function run(): void
    {
        $supportId = DB::table('users')->where('admin_role', 'support')->value('id')
            ?? DB::table('users')->where('role', 2)->value('id');
        $users = DB::table('users')->whereIn('role', [0, 1])->pluck('id')->all();

        foreach (self::SUBJECTS as $i => $subject) {
            $status  = ['open', 'pending', 'closed'][$i % 3];
            $created = now()->subDays(fake()->numberBetween(1, 30));

            DB::table('support_tickets')->insert([
                'user_id'     => fake()->randomElement($users),
                'subject'     => $subject,
                'priority'    => fake()->randomElement(['low', 'normal', 'normal', 'high']),
                'status'      => $status,
                'assigned_to' => $status === 'open' && $i % 2 === 0 ? null : $supportId, // some unassigned
                'created_at'  => $created,
                'updated_at'  => $created,
            ]);
        }
    }
}
