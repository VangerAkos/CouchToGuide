<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\Notifier;
use App\Services\PayoutReleaser;
use App\Services\PayPal;
use App\Services\Sessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Write actions of the admin workspace (/dashboard for users with role = admin).
 * Every action requires an admin; team roles, platform settings and the
 * commission rate additionally require the super_admin role.
 */
class AdminDashboardController extends Controller
{
    private const SUPER = 'super_admin';
    private const MOD = 'moderator';
    private const SUPPORT = 'support';

    /* ---------- Guide applications ---------- */

    public function decideApplication(Request $request, int $application): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $row = DB::table('guide_applications')->where('id', $application)->first();
        abort_if($row === null, 404);

        $data = $request->validate([
            'decision'   => ['required', Rule::in(['approve', 'reject', 'request_info'])],
            'admin_note' => ['nullable', 'required_unless:decision,approve', 'string', 'max:2000'],
        ], ['admin_note.required_unless' => 'Add a note so the applicant knows what to do next.']);

        $status = ['approve' => 'approved', 'reject' => 'rejected', 'request_info' => 'info_requested'][$data['decision']];

        DB::transaction(function () use ($row, $data, $status, $admin) {
            DB::table('guide_applications')->where('id', $row->id)->update([
                'status'      => $status,
                'admin_note'  => $data['admin_note'] ?? null,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'updated_at'  => now(),
            ]);

            $profile = DB::table('guide_data')->where('user_id', $row->user_id)->first();

            if ($status === 'approved') {
                // Admins keep their role; everyone else becomes a guide.
                DB::table('users')->where('id', $row->user_id)->where('role', User::ROLE_USER)
                    ->update(['role' => User::ROLE_GUIDE, 'updated_at' => now()]);

                if ($profile) {
                    DB::table('guide_data')->where('id', $profile->id)->update([
                        'verified_by_admin' => true,
                        'is_active'         => true,
                        'updated_at'        => now(),
                    ]);
                } else {
                    DB::table('guide_data')->insert([
                        'user_id'           => $row->user_id,
                        // The application form has no specialization; the guide can be re-categorised later.
                        'specialization_id' => DB::table('specializations')->orderBy('id')->value('id'),
                        'city_id'           => $row->city_id,
                        'bio'               => $row->bio,
                        'verified'          => false,
                        'verified_by_admin' => true,
                        'is_active'         => true,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            } elseif ($status === 'rejected' && $profile) {
                DB::table('guide_data')->where('id', $profile->id)->update([
                    'verified_by_admin' => false,
                    'is_active'         => false,
                    'updated_at'        => now(),
                ]);
            }

            $this->notify($row->user_id, 'application_'.$status, [
                'approved'       => 'Your guide application was approved',
                'rejected'       => 'Your guide application was not approved',
                'info_requested' => 'We need more information for your guide application',
            ][$status], $data['admin_note'] ?? null);
        });

        AuditLog::record($admin, 'application.'.$data['decision'], 'guide_application', (int) $row->id, ['user_id' => (int) $row->user_id]);

        return $this->done('applications', 'Application '.str_replace('_', ' ', $status).'.');
    }

    /* ---------- Travelers ---------- */

    public function setTravelerStatus(Request $request, int $traveler): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD, self::SUPPORT);

        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);

        // Travelers and guides can be suspended; admins cannot be changed here.
        $member = User::where('id', $traveler)->whereIn('role', [User::ROLE_USER, User::ROLE_GUIDE])->first();
        abort_if($member === null, 404);

        $member->forceFill(['status' => $data['status']])->save();

        if ($data['status'] === 'suspended') {
            Sessions::endAllFor($member); // out on every device right away, "remember me" included
        }

        AuditLog::record($admin, 'user.'.$data['status'], 'user', (int) $member->id);

        return $this->done('travelers', $data['status'] === 'suspended' ? 'Account flagged and suspended.' : 'Account restored.');
    }

    /* ---------- Bookings ---------- */

    public function refundBooking(Request $request, PayPal $paypal, int $booking): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPPORT);

        // The booking row stays locked until it is marked refunded, so a guide or traveler action
        // running at the same moment cannot change it in between.
        [$error, $row] = DB::transaction(function () use ($booking, $paypal) {
            $row = DB::table('bookings')->where('id', $booking)->lockForUpdate()->first();
            abort_if($row === null, 404);

            if (! in_array($row->status, ['pending', 'confirmed', 'completed', 'disputed'], true)) {
                return ['Only pending, confirmed, completed or disputed bookings can be refunded.', $row];
            }

            // Payments taken through PayPal are really sent back; older/manual ones are only marked.
            $payment = DB::table('payments')->where('booking_id', $row->id)->where('status', 'paid')->first();

            if ($payment && $payment->provider === 'paypal' && $payment->provider_ref) {
                try {
                    $paypal->refundCapture($payment->provider_ref);
                } catch (\Throwable $e) {
                    Log::error('PayPal refund failed', ['booking' => $row->id, 'error' => $e->getMessage()]);

                    return ['PayPal could not refund this payment, so nothing was changed. '.$e->getMessage(), $row];
                }
            }

            DB::table('bookings')->where('id', $row->id)->update(['status' => 'refunded', 'updated_at' => now()]);
            DB::table('payments')->where('booking_id', $row->id)->where('status', 'paid')
                ->update(['status' => 'refunded', 'updated_at' => now()]);

            // A refunded upcoming tour frees the guide's slot again.
            DB::table('availability_slots')
                ->where('guide_id', $row->guide_id)
                ->whereDate('date', substr((string) $row->booking_date, 0, 10))
                ->where('start_time', $row->start_time)
                ->where('date', '>=', now()->toDateString())
                ->update(['is_booked' => false, 'updated_at' => now()]);

            $this->notify($row->traveler_id, 'booking_refunded', 'Your booking was refunded', null, '/dashboard');

            return [null, $row];
        });

        if ($error !== null) {
            return $this->fail('bookings', $error);
        }

        AuditLog::record($admin, 'booking.refund', 'booking', (int) $row->id, [
            'previous_status' => $row->status,
            'amount'          => (float) $row->price_total,
            'currency'        => $row->currency,
        ]);

        return $this->done('bookings', 'Booking marked as refunded.');
    }

    public function resolveDispute(Request $request, int $booking): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPPORT);

        $updated = DB::table('bookings')->where('id', $booking)->where('status', 'disputed')
            ->update(['status' => 'completed', 'updated_at' => now()]);

        if ($updated) {
            AuditLog::record($admin, 'booking.resolve_dispute', 'booking', $booking);
        }

        return $updated
            ? $this->done('bookings', 'Dispute resolved. The booking counts as completed.')
            : $this->fail('bookings', 'This booking is not disputed.');
    }

    /* ---------- Cities, events & venues ---------- */

    public function storeCity(Request $request): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'country'        => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:5000'],
            'hero_image_url' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        $slug = Str::slug($data['name']);
        if ($slug === '' || DB::table('cities')->where('slug', $slug)->exists()) {
            return back()->withInput()->withErrors(['name' => 'A city with this name already exists.']);
        }

        $cityId = DB::table('cities')->insertGetId($data + [
            'slug'        => $slug,
            'is_featured' => $request->boolean('is_featured'),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        AuditLog::record($admin, 'city.create', 'city', (int) $cityId, ['name' => $data['name']]);

        return $this->done('cities', 'City added.');
    }

    public function setCityFeatured(Request $request, int $city): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $updated = DB::table('cities')->where('id', $city)
            ->update(['is_featured' => $request->boolean('is_featured'), 'updated_at' => now()]);
        abort_if($updated === 0, 404);

        AuditLog::record($admin, 'city.featured', 'city', $city, ['is_featured' => $request->boolean('is_featured')]);

        return $this->done('cities', 'City updated.');
    }

    public function storeVenue(Request $request): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $data = $request->validate([
            'city_id'     => ['required', 'integer', 'exists:cities,id'],
            'type'        => ['required', Rule::in(['event', 'venue'])],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address'     => ['nullable', 'string', 'max:255'],
            'start_date'  => ['nullable', 'required_if:type,event', 'date_format:Y-m-d'],
            'end_date'    => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'image_url'   => ['nullable', 'url:http,https', 'max:255'],
            'schedule_note' => ['nullable', 'string', 'max:255'],
        ]);

        // Dates only make sense for events.
        if ($data['type'] === 'venue') {
            $data['start_date'] = $data['end_date'] = null;
        }

        $venueId = DB::table('venues_events')->insertGetId($data + [
            'is_featured' => $request->boolean('is_featured'),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        AuditLog::record($admin, 'venue.create', 'venue_event', (int) $venueId, ['name' => $data['name']]);

        return $this->done('venues', ucfirst($data['type']).' added.');
    }

    public function setVenueFeatured(Request $request, int $venue): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $updated = DB::table('venues_events')->where('id', $venue)
            ->update(['is_featured' => $request->boolean('is_featured'), 'updated_at' => now()]);
        abort_if($updated === 0, 404);

        AuditLog::record($admin, 'venue.featured', 'venue_event', $venue, ['is_featured' => $request->boolean('is_featured')]);

        return $this->done('venues', 'Listing updated.');
    }

    /* ---------- Payments & payouts ---------- */

    public function updateCommission(Request $request): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPER);

        $data = $request->validate(['rate' => ['required', 'numeric', 'min:0', 'max:50']]);

        AuditLog::record($admin, 'settings.commission', 'setting', null, [
            'from' => DB::table('settings')->where('key', 'commission_rate')->value('value'),
            'to'   => (string) round($data['rate'] / 100, 4),
        ]);

        // Stored as a fraction (12% → 0.12). Applies to new bookings only.
        DB::table('settings')->updateOrInsert(
            ['key' => 'commission_rate'],
            ['value' => (string) round($data['rate'] / 100, 4), 'updated_at' => now()]
        );

        return $this->done('payments', 'Commission rate updated. It applies to new bookings.');
    }

    /** Same job the scheduler runs hourly; lets an admin trigger it by hand. */
    public function releasePayouts(Request $request, PayoutReleaser $releaser): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPPORT);

        $result = $releaser->release();

        AuditLog::record($admin, 'payouts.release', null, null, $result);

        return $this->done('payments', $result['bookings'] > 0
            ? sprintf('%d finished tour(s) cleared. The earnings are now in the guides\' balances.', $result['bookings'])
            : 'Nothing to clear right now. Earnings clear '.PayoutReleaser::HOLD_HOURS.' hours after a tour ends.');
    }

    public function setPayoutStatus(Request $request, int $payout): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPER);

        $row = DB::table('payouts')->where('id', $payout)->first();
        abort_if($row === null, 404);

        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected', 'paid'])]]);

        // requested → approved | rejected, approved → paid | rejected
        $allowed = ['requested' => ['approved', 'rejected'], 'approved' => ['paid', 'rejected']][$row->status] ?? [];
        if (! in_array($data['status'], $allowed, true)) {
            return $this->fail('payments', 'This payout can no longer be changed that way.');
        }

        DB::transaction(function () use ($row, $data, $admin) {
            DB::table('payouts')->where('id', $row->id)->update([
                'status'      => $data['status'],
                'approved_by' => $admin->id,
                'paid_at'     => $data['status'] === 'paid' ? now() : null,
                'updated_at'  => now(),
            ]);

            $guideUserId = DB::table('guide_data')->where('id', $row->guide_id)->value('user_id');
            if ($guideUserId) {
                $this->notify($guideUserId, 'payout_'.$data['status'], 'Your payout was '.$data['status'], null, '/dashboard?tab=earnings');
            }
        });

        AuditLog::record($admin, 'payout.'.$data['status'], 'payout', (int) $row->id, [
            'from'   => $row->status,
            'amount' => (float) $row->amount,
        ]);

        return $this->done('payments', 'Payout '.$data['status'].'.');
    }

    /* ---------- Reviews & reports ---------- */

    public function moderateReview(Request $request, int $review): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $row = DB::table('reviews')->where('id', $review)->first();
        abort_if($row === null, 404);

        $data = $request->validate(['action' => ['required', Rule::in(['keep', 'remove'])]]);

        DB::transaction(function () use ($row, $data, $admin) {
            DB::table('reviews')->where('id', $row->id)->update(
                ($data['action'] === 'remove' ? ['status' => 'removed'] : ['status' => 'visible'])
                + ['is_flagged' => false, 'updated_at' => now()]
            );

            // Close the reports that pointed at this review.
            DB::table('reports')->where('target_type', 'review')->where('target_id', $row->id)->where('status', 'open')->update([
                'status'     => $data['action'] === 'remove' ? 'resolved' : 'dismissed',
                'handled_by' => $admin->id,
                'updated_at' => now(),
            ]);

            // Keep the guide's public rating in sync (visible reviews only).
            $stats = DB::table('reviews')->where('guide_id', $row->guide_id)->where('status', 'visible')
                ->selectRaw('COUNT(*) as cnt, AVG(rating) as avg')->first();

            DB::table('guide_data')->where('id', $row->guide_id)->update([
                'review_count' => (int) $stats->cnt,
                'rating_avg'   => round((float) ($stats->avg ?? 0), 2),
                'updated_at'   => now(),
            ]);
        });

        AuditLog::record($admin, 'review.'.$data['action'], 'review', (int) $row->id);

        return $this->done('reviews', $data['action'] === 'remove' ? 'Review removed.' : 'Review kept and unflagged.');
    }

    public function setReportStatus(Request $request, int $report): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $data = $request->validate(['status' => ['required', Rule::in(['resolved', 'dismissed'])]]);

        $updated = DB::table('reports')->where('id', $report)->where('status', 'open')
            ->update(['status' => $data['status'], 'handled_by' => $admin->id, 'updated_at' => now()]);

        if ($updated) {
            AuditLog::record($admin, 'report.'.$data['status'], 'report', $report);
        }

        return $updated
            ? $this->done('reviews', 'Report '.$data['status'].'.')
            : $this->fail('reviews', 'This report is already closed.');
    }

    /* ---------- Support tickets ---------- */

    public function replyToTicket(Request $request, int $ticket): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPPORT, self::MOD);

        $row = DB::table('support_tickets')->where('id', $ticket)->first();
        abort_if($row === null, 404);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        DB::transaction(function () use ($row, $data, $admin) {
            DB::table('ticket_messages')->insert([
                'ticket_id'  => $row->id,
                'sender_id'  => $admin->id,
                'body'       => trim($data['body']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Replying takes the ticket and puts it in "waiting for the user".
            DB::table('support_tickets')->where('id', $row->id)->update([
                'status'      => $row->status === 'closed' ? 'closed' : 'pending',
                'assigned_to' => $row->assigned_to ?? $admin->id,
                'updated_at'  => now(),
            ]);

            $this->notify($row->user_id, 'ticket_reply', 'Support replied to your ticket', $row->subject);
        });

        AuditLog::record($admin, 'ticket.reply', 'support_ticket', (int) $row->id);

        return $this->done('tickets', 'Reply sent.', ['ticket' => $row->id]);
    }

    public function setTicketStatus(Request $request, int $ticket): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPPORT, self::MOD);

        $data = $request->validate(['status' => ['required', Rule::in(['open', 'pending', 'closed'])]]);

        $row = DB::table('support_tickets')->where('id', $ticket)->first();
        abort_if($row === null, 404);

        DB::table('support_tickets')->where('id', $row->id)->update([
            'status'      => $data['status'],
            'assigned_to' => $row->assigned_to ?? $admin->id,
            'updated_at'  => now(),
        ]);

        AuditLog::record($admin, 'ticket.'.$data['status'], 'support_ticket', (int) $row->id);

        return $this->done('tickets', $data['status'] === 'closed' ? 'Ticket resolved.' : 'Ticket reopened.', ['ticket' => $row->id]);
    }

    /* ---------- Content ---------- */

    public function saveContent(Request $request): RedirectResponse
    {
        $admin = $this->admin($request, self::MOD);

        $data = $request->validate([
            'blocks'             => ['nullable', 'array'],
            'blocks.*.title'     => ['nullable', 'string', 'max:255'],
            'blocks.*.text'      => ['nullable', 'string', 'max:5000'],
            'blocks.*.image_url' => ['nullable', 'url:http,https', 'max:255'],
            // "/page" or "https://…", but not "//evil.com" or "/\evil.com" (browsers treat both as another site).
            'blocks.*.link'      => ['nullable', 'string', 'max:255', 'regex:/^(\/(?![\/\\\\])|https?:\/\/)[^\s\\\\]*$/'],
            'featured_cities'    => ['nullable', 'array'],
            'featured_cities.*'  => ['integer', 'exists:cities,id'],
        ], ['blocks.*.link.regex' => 'Links must start with / or http(s)://.']);

        DB::transaction(function () use ($request, $data) {
            foreach ($data['blocks'] ?? [] as $id => $block) {
                DB::table('content_blocks')->where('id', (int) $id)->update([
                    'title'      => $block['title'] ?? null,
                    'text'       => $block['text'] ?? null,
                    'image_url'  => $block['image_url'] ?? null,
                    'link'       => $block['link'] ?? null,
                    'is_active'  => $request->boolean("blocks.$id.is_active"),
                    'updated_at' => now(),
                ]);
            }

            $featured = array_map('intval', $data['featured_cities'] ?? []);
            DB::table('cities')->whereIn('id', $featured)->update(['is_featured' => true, 'updated_at' => now()]);
            DB::table('cities')->whereNotIn('id', $featured)->update(['is_featured' => false, 'updated_at' => now()]);
        });

        AuditLog::record($admin, 'content.save', null, null, [
            'blocks'          => array_map('intval', array_keys($data['blocks'] ?? [])),
            'featured_cities' => array_map('intval', $data['featured_cities'] ?? []),
        ]);

        return $this->done('content', 'Content saved.');
    }

    /* ---------- Settings & roles (super admin only) ---------- */

    public function updateRole(Request $request, int $member): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPER);

        $data = $request->validate(['admin_role' => ['required', Rule::in(['super_admin', 'moderator', 'support'])]]);

        if ($member === (int) $admin->id) {
            return $this->fail('settings', 'You cannot change your own role.');
        }

        $before = DB::table('users')->where('id', $member)->where('role', User::ROLE_ADMIN)->value('admin_role');

        $updated = DB::table('users')->where('id', $member)->where('role', User::ROLE_ADMIN)
            ->update(['admin_role' => $data['admin_role'], 'updated_at' => now()]);
        abort_if($updated === 0, 404);

        AuditLog::record($admin, 'admin.role', 'user', $member, ['from' => $before, 'to' => $data['admin_role']]);

        return $this->done('settings', 'Role updated.');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $admin = $this->admin($request, self::SUPER);

        $data = $request->validate([
            'default_currency'       => ['required', 'string', 'size:3', 'alpha'],
            'min_payout_amount'      => ['required', 'numeric', 'min:0', 'max:100000'],
            'max_guests_per_booking' => ['required', 'integer', 'min:1', 'max:500'],
            'support_email'          => ['required', 'email', 'max:255'],
        ]);

        $data['default_currency'] = strtoupper($data['default_currency']);
        $data['min_payout_amount'] = number_format((float) $data['min_payout_amount'], 2, '.', '');

        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => (string) $value, 'updated_at' => now()]);
        }

        AuditLog::record($admin, 'settings.platform', 'setting', null, $data);

        return $this->done('settings', 'Platform settings saved.');
    }

    /* ---------- Helpers ---------- */

    /**
     * Who may do what:
     *   super_admin  everything (money settings, roles and payouts are super-only)
     *   moderator    applications, travelers, reviews & reports, cities, venues, content, tickets
     *   support      tickets, travelers, booking refunds and disputes
     *
     * Pass the team roles that may run the action; none means "any admin".
     */
    private function admin(Request $request, string ...$roles): User
    {
        $user = $request->user();
        abort_unless((int) $user->role === User::ROLE_ADMIN, 403);

        $allowed = $user->admin_role === 'super_admin' || $roles === [] || in_array($user->admin_role, $roles, true);
        abort_unless($allowed, 403, 'Your admin role is not allowed to do this.');

        return $user;
    }

    private function notify(int $userId, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        Notifier::send($userId, $type, $title, $body, $link);
    }

    private function done(string $tab, string $message, array $params = []): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => $tab] + $params)->with('status', $message);
    }

    private function fail(string $tab, string $message): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => $tab])->withErrors(['action' => $message]);
    }
}
