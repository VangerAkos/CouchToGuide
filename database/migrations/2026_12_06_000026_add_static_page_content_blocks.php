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
                'text' => <<<'TEXT'
CouchToGuide is an online marketplace where travelers book verified, in-person local tour guides across the Balkans. You can find a guide by city, or by the event or venue you want to see. Every tour happens face to face, with a real person who knows the place they are showing you.

We think the best way to see a city is with someone who knows it well. A good guide can explain what you are looking at, point you toward places worth your time, and make a busy museum or a one-off festival easier to enjoy.

CouchToGuide is not a tour operator. Our guides are independent and deliver the tours themselves. Guides apply separately, and our team reviews every application before a guide can host.

We are still growing, and this page will be updated as we add cities and venues. If you have a question about how the platform works, the Help Center and Contact pages are the best places to start.
TEXT,
            ],
            'page_safety' => [
                'title' => 'Safety and Verification',
                'text' => <<<'TEXT'
Meeting someone in a new place deserves care. Every guide applies with their city, a bio and a sample tour, and our team reviews each application before the guide can host. We may also check a guide's location against their city. Verification is a starting point, not a guarantee, so please use your own judgment as well.

You pay online through PayPal, not in cash to the guide. The platform holds your payment until 24 hours after the tour ends. If a guide declines your booking, you are refunded in full.

If something goes wrong, you can report a problem from the start of the tour until 24 hours after it ends, for example if the guide did not show up. Your payment is then frozen while our team reviews it, and it may be refunded.

Reviews help other travelers decide, and our team can remove reviews that break the rules. Accounts that break the rules can be suspended.

If you ever feel unsafe, leave the situation and contact local emergency services first. Let us know afterwards through the Contact page.
TEXT,
            ],
            'page_help' => [
                'title' => 'Help Center',
                'text' => <<<'TEXT'
Booking: choose a city or event, pick a tour, a time and the number of guests, and pay the full price online through PayPal. The price is for the whole group. Your booking is a request until the guide accepts it. If the guide declines, you are refunded in full.

Cancelling: you can cancel for free, with a full refund, until 24 hours before the tour starts. After that, you can no longer cancel online.

Reporting a problem: from the start of the tour until 24 hours after it ends, you can report a problem, for example if the guide did not show up. Your payment is then frozen while our team reviews it, and it may be refunded.

Reviews: after a completed booking you can leave one star rating and a comment. Guides can reply to reviews.

Guides: apply through the guide application with your city, a bio and a sample tour. Our team reviews it before you can host. The platform holds each payment until 24 hours after the tour ends. Then your share, the price minus the platform commission, is added to your balance, and you can withdraw it to your bank account (IBAN).

Still stuck? Use the Contact page and include your booking details.
TEXT,
            ],
            'page_contact' => [
                'title' => 'Contact Us',
                'text' => <<<'TEXT'
You can reach us for help with bookings, payments, guide applications, problems with a tour, or requests about your personal data. Include your booking details if you have them so we can find your information quickly.

CouchToGuide serves travelers and guides across the Balkans.
TEXT,
            ],
            'page_terms' => [
                'title' => 'Terms of Service',
                'text' => <<<'TEXT'
## What CouchToGuide is

CouchToGuide is an online marketplace where travelers book verified, in-person local tour guides across the Balkans, by city and by event or venue. These terms apply when you use our website and services.

CouchToGuide is not a tour operator. Guides are independent and deliver the tours themselves. We provide the platform, take payments and help when something goes wrong.

## Who can use it

You must be at least 18 years old to use CouchToGuide. By creating an account or making a booking, you confirm that you are an adult and that you accept these terms.

## Your account

Travelers register with their name, email address and password. You must verify your email address. You can also choose to continue with Google. Guides apply separately and are reviewed by our team before they can host.

Give us accurate information and keep it up to date. Keep your password safe, and tell us if you think someone else has used your account. You are responsible for what happens under your account.

## For travelers: bookings and payments

To book, you pick a tour, a time and the number of guests, and you pay the full price online through PayPal. The price is for the whole group.

A booking is a request until the guide accepts it. If the guide declines, you are refunded in full.

## Cancellations and refunds

You can cancel for free, and get a full refund, until 24 hours before the tour starts. After that, you cannot cancel online.

If a guide declines your booking, you are refunded in full.

## If something goes wrong

From the start of the tour until 24 hours after it ends, you can report a problem, for example if the guide did not show up. When you do, the payment is frozen while our team reviews your report. We may refund you. Our decision is based on what we can see on the platform and what both sides tell us.

## For guides

To host, you apply with your city, a bio and a sample tour. Our team reviews your application and decides whether you can host. We may check your location against your city using your IP address through a third-party geolocation service.

You are an independent guide, not our employee. You deliver the tours yourself, you decide which bookings to accept, and you are responsible for turning up, for the quality of your tour, and for following the law that applies to you, including any licences, taxes and permits.

## Commission and payouts

We keep a commission from each booking. The platform holds the payment until 24 hours after the tour ends. Then your share, which is the price minus the commission, is added to your balance. You can withdraw your balance to your bank account (IBAN). You are responsible for giving us correct bank details.

If a payment is refunded or frozen because of a problem report, it is not paid out to you.

## Reviews and content

After a completed booking, a traveler can leave one star rating and one comment. Guides can reply. Reviews must be honest and based on a real booking. Our team can remove reviews that break the rules.

You are responsible for what you post, such as your bio, photos, tours and reviews. You give us permission to display it on the platform so that we can run the service.

## What is not allowed

You must not give false information or pretend to be someone else. You must not use the platform to cheat, defraud or harass anyone, or post unlawful, abusive or misleading content.

You must not write fake reviews or pay for reviews. You must not try to avoid the platform's payments for bookings made through it. You must not interfere with the service or try to access other people's accounts or data.

## Suspension and closing accounts

We can suspend an account that breaks these rules. You can ask us to close your account at any time through the Contact page. Closing an account does not cancel your duties for bookings already made, and we keep payment records as long as the law requires.

## Our responsibility

We provide the platform, but we do not run the tours. Guides are independent, and we do not guarantee any particular guide or the quality of any tour. Our verification is a starting point, not a guarantee.

We do not exclude responsibility that cannot be excluded by law. Beyond that, to the extent the law allows, we are not responsible for losses that come from a guide's or traveler's own actions, or from events outside our control.

## Changes to these terms

We may change these terms. When we do, we will publish the new version on this page. If you keep using CouchToGuide after a change takes effect, you accept the new terms.

## Contact

If you have questions about these terms, contact us through the Contact page. These terms are governed by the laws of the country where CouchToGuide is established.
TEXT,
            ],
            'page_privacy' => [
                'title' => 'Privacy Policy',
                'text' => <<<'TEXT'
## What this policy covers

This policy explains what personal data CouchToGuide collects, why we use it, who we share it with and what choices you have. It applies to travelers, guides and visitors who use our website and services. In this policy, "we" and "us" mean CouchToGuide.

## What we collect

Everyone with an account: your name, email address, hashed password, your IP address at sign-up and login, your preferred language and currency, and notifications we send you. You may also add a phone number and a profile photo URL.

Bookings: the date, time, number of guests, price and any notes you write for the guide.

Reviews and support: reviews you write, and support tickets with their messages.

Guides also give us a bio, city, languages, tours, availability, a payout bank account number (stored encrypted) and a history of payouts.

If you choose "Continue with Google", Google tells us the details needed to sign you in.

## Why we use it

Account data (name, email, password, phone, photo, language and currency) is used to create and run your account, to verify your email address and to show the right language and currency.

Booking data is used to provide the booking. Your name and booking details, including your notes, go to the other party of the booking. Payment data is used to process payments, issue refunds and pay out guides.

Your email address and notifications are used to send emails about verification, password resets, bookings and payouts.

Guide data (bio, city, languages, tours, availability) is used to review applications and to show your profile and tours. Your IP address is used to check a guide's location against their city, and to prevent fraud and abuse.

Reviews, support tickets and their messages are used to show reviews, handle problems and help you.

We also use data to keep the platform secure and prevent fraud and abuse, and to meet our legal obligations, such as accounting and tax rules.

## Payments

Payments are processed by PayPal. We never see or store your card numbers or PayPal password. We only receive PayPal's payment reference, the amount and the status of the payment.

Guides' bank account numbers are used only to pay out their balance.

## Cookies

We use only strictly necessary cookies: a session cookie that keeps you logged in, and a security (CSRF) token. If you choose "remember me", we also set an optional cookie to keep you signed in. We do not use advertising or analytics cookies.

## Who we share it with

We share data only with the following.

The other party of a booking: travelers and guides see each other's name and booking details. PayPal, to process payments. Our email delivery provider, to send you emails.

An IP geolocation service, which receives only an IP address, for guide location checks. Google, only if you choose Google sign-in. Authorities, when the law requires it.

## How long we keep it

We keep your data while your account is open and as long as we need it to run the service. If you ask us to delete your account, we delete your data, except records of payments, which we keep as long as accounting and tax law requires.

## How we protect it

Passwords are stored hashed, and guides' bank account numbers are stored encrypted. No system is perfectly secure, so please also keep your own password safe.

## Your rights

You can ask us for access to your data, for a correction, for deletion, or for a copy of your data. You can also object to how we use it. Send your request through the Contact page. If you are not happy with our answer, you can complain to your data-protection authority.

## Children

CouchToGuide is for adults aged 18 and over. We do not knowingly collect data from children. If you think a child has given us data, contact us and we will deal with it.

## Changes to this policy

We may update this policy. When we do, we will publish the new version on this page.

## Contact

For privacy questions or requests, contact us through the Contact page.
TEXT,
            ],
        ];
    }
};
