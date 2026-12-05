<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->pages() as $key => $page) {
            if (DB::table('content_blocks')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('content_blocks')->insert([
                'key' => $key,
                'title' => $page['title'],
                'text' => $page['text'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('content_blocks')
            ->whereIn('key', array_keys($this->pages()))
            ->delete();
    }

    private function pages(): array
    {
        return [
            'page_about' => [
                'title' => 'About CouchToGuide',
                'text' => implode("\n\n", [
                    "CouchToGuide connects travelers with verified, in-person local tour guides in European cities, at cultural events, and at historic venues. Every tour happens face to face, with a real person who knows the place they are showing you.",
                    "We think the best way to see a city is with someone who knows it well. A good guide can explain what you are looking at, point you toward places that are worth your time, and make a busy museum or a one-off festival easier to navigate.",
                    "Guides apply to join the platform. Our team reviews every application before a guide can take bookings, so you know who you are meeting before you book.",
                    "We are still growing, and this page will be updated as we add cities and venues. If you have a question about how the platform works, the Help Center and Contact pages are the best places to start.",
                ]),
            ],
            'page_safety' => [
                'title' => 'Safety and Verification',
                'text' => implode("\n\n", [
                    "Meeting someone in a new city deserves care, so our team reviews every guide application before a guide can take bookings. Verification is a starting point, not a guarantee, so please use your own judgment as well.",
                    "Keep your plans on the platform. Use the messages there to agree on a meeting point and time, so there is a clear record of what was arranged.",
                    "Payments are held through the platform rather than paid straight to the guide. Funds stay held until 24 hours after a tour, and you are refunded if a guide declines your booking or does not show up.",
                    "If something goes wrong during a tour, contact support as soon as you can so our team can look into it.",
                    "If you ever feel unsafe, leave the situation and contact local emergency services first. Let us know afterwards.",
                ]),
            ],
            'page_help' => [
                'title' => 'Help Center',
                'text' => implode("\n\n", [
                    "This page covers the questions travelers and guides ask most often. If your question is not answered here, contact our support team.",
                    "To book a tour, choose a city or event, pick a guide and a time that suits you, and complete checkout. Your booking is confirmed once the guide accepts it.",
                    "If a guide declines a booking or does not show up at the agreed meeting point, your payment is refunded. Payments are held until 24 hours after a tour, so issues can be raised before the money is released.",
                    "Guides apply through the Become a Guide page. Applications are reviewed by our team, and a guide can accept bookings only after review.",
                    "Need to change something? Contact support with your booking details and we will help you find the right next step.",
                ]),
            ],
            'page_contact' => [
                'title' => 'Contact Us',
                'text' => implode("\n\n", [
                    "You can reach our support team by email for help with bookings, payments, guide applications, or anything else about CouchToGuide. Include your booking details if you have them so we can find your information quickly.",
                ]),
            ],
            'page_terms' => [
                'title' => 'Terms of Service',
                'text' => implode("\n\n", [
                    "Draft text. Replace this with your reviewed legal text before launch.",
                    "This section will set out the rules for using this platform as a traveler or as a guide. It will cover who can use the platform, how accounts work, and what is expected of each party.",
                    "It will explain how bookings, payments, cancellations, and refunds work, including the period during which payments are held and when a refund applies.",
                    "It will describe the responsibilities guides take on when they apply and accept bookings, and how reviews and reports are handled.",
                    "It will also cover what happens if an account breaks these rules, and how changes to these terms are communicated.",
                ]),
            ],
            'page_privacy' => [
                'title' => 'Privacy Policy',
                'text' => implode("\n\n", [
                    "Draft text. Replace this with your reviewed legal text before launch.",
                    "This section will explain what personal information this platform collects when you create an account, book a tour, or apply to become a guide.",
                    "It will describe how that information is used to run bookings, review guide applications, send notifications, and support customers.",
                    "It will explain who the information is shared with, such as the guide on a booking or the payment provider, and why.",
                    "It will also cover how long information is kept, the choices you have about your data, and how to contact us about privacy questions.",
                ]),
            ],
        ];
    }
};
