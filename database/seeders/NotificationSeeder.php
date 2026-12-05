<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationSeeder extends Seeder
{
    private const BOOKING_TITLES = [
        'pending'   => 'Booking request sent',
        'confirmed' => 'Your booking is confirmed',
        'completed' => 'How was your tour? Leave a review',
        'cancelled' => 'Your booking was cancelled',
        'refunded'  => 'Your refund has been issued',
        'disputed'  => 'We\'re looking into your dispute',
    ];

    public function run(): void
    {
        $guideUserIds = DB::table('guide_data')->pluck('user_id', 'id');

        // Booking updates for travelers, and "new booking" for guides
        foreach (DB::table('bookings')->orderBy('id')->limit(40)->get() as $booking) {
            $this->notify($booking->traveler_id, "booking_{$booking->status}", self::BOOKING_TITLES[$booking->status], "/bookings/{$booking->id}");
            $this->notify($guideUserIds[$booking->guide_id], 'new_booking', 'You have a new booking', "/guide/bookings/{$booking->id}");
        }

        // New reviews for guides
        foreach (DB::table('reviews')->limit(15)->get() as $review) {
            $this->notify($guideUserIds[$review->guide_id], 'review_received', "You received a {$review->rating}-star review", "/guide/reviews/{$review->id}");
        }

        // Paid payouts
        foreach (DB::table('payouts')->where('status', 'paid')->get() as $payout) {
            $this->notify($guideUserIds[$payout->guide_id], 'payout_paid', "Payout of €{$payout->amount} sent", "/guide/payouts/{$payout->id}");
        }

        // Unread messages
        $unread = DB::table('messages')
            ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->whereNull('messages.read_at')
            ->select('messages.sender_id', 'conversations.*')
            ->get();

        foreach ($unread as $row) {
            $recipient = (int) $row->sender_id === (int) $row->traveler_id ? $guideUserIds[$row->guide_id] : $row->traveler_id;
            $this->notify($recipient, 'new_message', 'You have a new message', "/messages/{$row->id}");
        }
    }

    private function notify(int $userId, string $type, string $title, string $link): void
    {
        $created = now()->subDays(fake()->numberBetween(0, 20));

        DB::table('notifications')->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'title'      => $title,
            'body'       => fake()->boolean(60) ? fake()->sentence() : null,
            'link'       => $link,
            'read_at'    => fake()->boolean(50) ? $created->copy()->addHours(fake()->numberBetween(1, 48)) : null,
            'created_at' => $created,
            'updated_at' => $created,
        ]);
    }
}
